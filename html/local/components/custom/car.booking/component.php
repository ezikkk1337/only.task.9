<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Loader;
use Bitrix\Main\Application;
use Bitrix\Main\Type\DateTime;
use Bitrix\Highloadblock\HighloadBlockTable;

if (!Loader::includeModule('highloadblock')) {
    ShowError("Модуль Highload-блоков не установлен");
    return;
}

if (!Loader::includeModule('iblock')) {
    ShowError("Модуль Информационных блоков не установлен");
    return;
}

class CarBookingComponent extends CBitrixComponent
{
    protected $errors = [];
    protected $hlEntities = [];
    
    /**
     * Проверка и обработка входных параметров
     */
    public function onPrepareComponentParams($arParams)
    {
        // Установка значений по умолчанию
        $arParams["CACHE_TYPE"] = isset($arParams["CACHE_TYPE"]) ? $arParams["CACHE_TYPE"] : "A";
        $arParams["CACHE_TIME"] = isset($arParams["CACHE_TIME"]) ? intval($arParams["CACHE_TIME"]) : 36000000;
        
        $arParams["CARS_HL_ID"] = intval($arParams["CARS_HL_ID"]) ?: 3; // Default test value
        $arParams["DRIVERS_HL_ID"] = intval($arParams["DRIVERS_HL_ID"]) ?: 1; // Default test value
        $arParams["POSITIONS_HL_ID"] = intval($arParams["POSITIONS_HL_ID"]) ?: 2; // Default test value
        $arParams["BOOKINGS_IBLOCK_ID"] = intval($arParams["BOOKINGS_IBLOCK_ID"]) ?: 1; // Default test value
        
        $arParams["USER_POSITION_FIELD"] = isset($arParams["USER_POSITION_FIELD"]) ? 
            $arParams["USER_POSITION_FIELD"] : "UF_USER_POSITION";
        
        $arParams["SHOW_DRIVER_INFO"] = $arParams["SHOW_DRIVER_INFO"] !== "N" ? "Y" : "N";
        $arParams["SHOW_CAR_CATEGORY"] = $arParams["SHOW_CAR_CATEGORY"] !== "N" ? "Y" : "N";
        $arParams["RETURN_DATA_ONLY"] = $arParams["RETURN_DATA_ONLY"] === "Y" ? "Y" : "N";
        
        return $arParams;
    }
    
    /**
     * Получение сущности HL-блока
     */
    protected function getHLEntity($hlId)
    {
        if (isset($this->hlEntities[$hlId])) {
            return $this->hlEntities[$hlId];
        }
        
        $hlblock = HighloadBlockTable::getById($hlId)->fetch();
        if (!$hlblock) {
            return false;
        }
        
        $entity = HighloadBlockTable::compileEntity($hlblock);
        $this->hlEntities[$hlId] = $entity->getDataClass();
        
        return $this->hlEntities[$hlId];
    }
    
    /**
     * Валидация входных параметров времени
     */
    protected function validateTimeParams()
    {
        $request = Application::getInstance()->getContext()->getRequest();
        
        $this->arResult["START_TIME"] = $request->get("start_time");
        $this->arResult["END_TIME"] = $request->get("end_time");
        
        if (!$this->arResult["START_TIME"] || !$this->arResult["END_TIME"]) {
            $this->errors[] = "Не указано время начала или окончания поездки";
            return false;
        }
        
        try {
            // Normalize time format for different input types
            $normalizedStartTime = str_replace('T', ' ', $this->arResult["START_TIME"]);
            $normalizedEndTime = str_replace('T', ' ', $this->arResult["END_TIME"]);
            
            // Use PHP DateTime for parsing, then convert to Bitrix DateTime
            $phpStartDateTime = null;
            $phpEndDateTime = null;
            
            // Try multiple date formats with PHP DateTime first
            $formats = [
                'Y-m-d H:i:s',
                'Y-m-d H:i', 
                'd.m.Y H:i:s',
                'd.m.Y H:i'
            ];
            
            // Try to parse start time with PHP DateTime
            foreach ($formats as $format) {
                $temp = \DateTime::createFromFormat($format, $normalizedStartTime);
                if ($temp !== false) {
                    $phpStartDateTime = $temp;
                    break;
                }
            }
            
            // Try to parse end time with PHP DateTime
            foreach ($formats as $format) {
                $temp = \DateTime::createFromFormat($format, $normalizedEndTime);
                if ($temp !== false) {
                    $phpEndDateTime = $temp;
                    break;
                }
            }
            
            // If parsing failed, try with new PHP DateTime()
            if (!$phpStartDateTime) {
                $phpStartDateTime = new \DateTime($normalizedStartTime);
            }
            if (!$phpEndDateTime) {
                $phpEndDateTime = new \DateTime($normalizedEndTime);
            }
            
            // Validate business logic
            if ($phpStartDateTime >= $phpEndDateTime) {
                $this->errors[] = "Время начала должно быть меньше времени окончания";
                return false;
            }
            
            // Check if start time is not too far in the past (allow some flexibility)
            $now = new \DateTime();
            $oneHourAgo = clone $now;
            $oneHourAgo->sub(new \DateInterval('PT1H'));
            
            if ($phpStartDateTime < $oneHourAgo) {
                $this->errors[] = "Время начала не может быть более чем на час раньше текущего времени";
                return false;
            }
            
            // Convert to Bitrix DateTime for further processing
            $this->arResult["START_DATETIME"] = new DateTime($phpStartDateTime->format('d.m.Y H:i:s'));
            $this->arResult["END_DATETIME"] = new DateTime($phpEndDateTime->format('d.m.Y H:i:s'));
            $this->arResult["PHP_START_DATETIME"] = $phpStartDateTime;
            $this->arResult["PHP_END_DATETIME"] = $phpEndDateTime;
            
        } catch (Exception $e) {
            $this->errors[] = "Неверный формат времени. Используйте формат: YYYY-MM-DD HH:MM или YYYY-MM-DDTHH:MM. Ошибка: " . $e->getMessage();
            return false;
        }
        
        return true;
    }
    
    /**
     * Получение текущего пользователя и его должности
     */
    protected function getCurrentUserPosition()
    {
        global $USER;
        
        if (!$USER->IsAuthorized()) {
            $this->errors[] = "Пользователь не авторизован";
            return false;
        }
        
        $userId = $USER->GetID();
        $this->arResult["USER_ID"] = $userId;
        
        // Получаем пользовательские поля
        $userFields = $USER->GetByID($userId)->Fetch();
        
        if (!isset($userFields[$this->arParams["USER_POSITION_FIELD"]]) || !$userFields[$this->arParams["USER_POSITION_FIELD"]]) {
            $this->errors[] = "У пользователя не указана должность (поле " . $this->arParams["USER_POSITION_FIELD"] . ")";
            return false;
        }
        
        // Теперь поле содержит название должности, а не ID
        $positionName = $userFields[$this->arParams["USER_POSITION_FIELD"]];
        $this->arResult["USER_POSITION_NAME"] = $positionName;
        
        return true;
    }
    
    /**
     * Получение доступных категорий комфорта для должности из HL-блока
     */
    protected function getAvailableComfortCategories()
    {
        if (!$this->arParams["POSITIONS_HL_ID"]) {
            $this->errors[] = "Не настроен HL-блок должностей";
            return false;
        }
        
        $positionsEntity = $this->getHLEntity($this->arParams["POSITIONS_HL_ID"]);
        if (!$positionsEntity) {
            $this->errors[] = "Не удалось получить сущность HL-блока должностей";
            return false;
        }
        
        // Теперь ищем по названию должности
        $rsPosition = $positionsEntity::getList([
            'filter' => ['UF_NAME' => $this->arResult["USER_POSITION_NAME"]],
            'select' => ['UF_NAME', 'UF_COMFORT_CATEGORIES']
        ]);
        
        if ($position = $rsPosition->fetch()) {
            // Обрабатываем множественное свойство категорий
            $categories = [];
            if (!empty($position["UF_COMFORT_CATEGORIES"])) {
                if (is_array($position["UF_COMFORT_CATEGORIES"])) {
                    $categories = $position["UF_COMFORT_CATEGORIES"];
                } else {
                    $categories = [$position["UF_COMFORT_CATEGORIES"]];
                }
            }
            
            $this->arResult["AVAILABLE_CATEGORIES"] = $categories;
            return true;
        }
        
        $this->errors[] = "Должность пользователя не найдена в HL-блоке";
        return false;
    }
    
    /**
     * Получение автомобилей по доступным категориям из HL-блока
     */
    protected function getAvailableCars()
    {
        if (!$this->arParams["CARS_HL_ID"]) {
            $this->errors[] = "Не настроен HL-блок автомобилей";
            return false;
        }
        
        if (empty($this->arResult["AVAILABLE_CATEGORIES"])) {
            $this->errors[] = "Для вашей должности не настроены доступные категории автомобилей";
            return false;
        }
        
        $carsEntity = $this->getHLEntity($this->arParams["CARS_HL_ID"]);
        if (!$carsEntity) {
            $this->errors[] = "Не удалось получить сущность HL-блока автомобилей";
            return false;
        }
        
        $rsCars = $carsEntity::getList([
            'filter' => [
                'UF_CATEGORY' => $this->arResult["AVAILABLE_CATEGORIES"],
                'UF_STATUS' => 'active'
            ],
            'select' => ['ID', 'UF_MODEL', 'UF_CATEGORY', 'UF_DRIVER_ID'],
            'order' => ['UF_MODEL' => 'ASC']
        ]);
        
        $cars = [];
        while ($car = $rsCars->fetch()) {
            $cars[$car["ID"]] = [
                "ID" => $car["ID"],
                "MODEL" => $car["UF_MODEL"],
                "COMFORT_CATEGORY" => $car["UF_CATEGORY"],
                "DRIVER_ID" => $car["UF_DRIVER_ID"]
            ];
        }
        
        $this->arResult["ALL_CARS"] = $cars;
        return true;
    }
    
    /**
     * Проверка занятости автомобилей на указанный период
     */
    protected function checkCarAvailability()
    {
        if (!$this->arParams["BOOKINGS_IBLOCK_ID"]) {
            $this->errors[] = "Не настроен инфоблок бронирований";
            return false;
        }
        
        $carIds = array_keys($this->arResult["ALL_CARS"]);
        if (empty($carIds)) {
            $this->arResult["AVAILABLE_CARS"] = [];
            return true;
        }
        
        // Находим пересекающиеся бронирования
        $arSelect = ["ID", "PROPERTY_CAR_ID"];
        $arFilter = [
            "IBLOCK_ID" => $this->arParams["BOOKINGS_IBLOCK_ID"],
            "ACTIVE" => "Y",
            "PROPERTY_CAR_ID" => $carIds,
            "PROPERTY_STATUS" => ["confirmed", "active"],
            [
                "LOGIC" => "OR",
                [
                    ">=PROPERTY_START_TIME" => $this->arResult["PHP_START_DATETIME"]->format("d.m.Y H:i:s"),
                    "<=PROPERTY_START_TIME" => $this->arResult["PHP_END_DATETIME"]->format("d.m.Y H:i:s")
                ],
                [
                    ">=PROPERTY_END_TIME" => $this->arResult["PHP_START_DATETIME"]->format("d.m.Y H:i:s"),
                    "<=PROPERTY_END_TIME" => $this->arResult["PHP_END_DATETIME"]->format("d.m.Y H:i:s")
                ],
                [
                    "<=PROPERTY_START_TIME" => $this->arResult["PHP_START_DATETIME"]->format("d.m.Y H:i:s"),
                    ">=PROPERTY_END_TIME" => $this->arResult["PHP_END_DATETIME"]->format("d.m.Y H:i:s")
                ]
            ]
        ];
        
        $bookedCarIds = [];
        $res = CIBlockElement::GetList([], $arFilter, false, false, $arSelect);
        
        while ($arBooking = $res->GetNext()) {
            $bookedCarIds[] = $arBooking["PROPERTY_CAR_ID_VALUE"];
        }
        
        // Формируем список доступных автомобилей
        $availableCars = [];
        foreach ($this->arResult["ALL_CARS"] as $carId => $carData) {
            if (!in_array($carId, $bookedCarIds)) {
                $availableCars[$carId] = $carData;
            }
        }
        
        $this->arResult["AVAILABLE_CARS"] = $availableCars;
        return true;
    }
    
    /**
     * Получение информации о водителях из HL-блока
     */
    protected function getDriversInfo()
    {
        if (!$this->arParams["DRIVERS_HL_ID"] || $this->arParams["SHOW_DRIVER_INFO"] !== "Y") {
            return true;
        }
        
        $driverIds = [];
        foreach ($this->arResult["AVAILABLE_CARS"] as $car) {
            if ($car["DRIVER_ID"]) {
                $driverIds[] = $car["DRIVER_ID"];
            }
        }
        
        if (empty($driverIds)) {
            return true;
        }
        
        $driversEntity = $this->getHLEntity($this->arParams["DRIVERS_HL_ID"]);
        if (!$driversEntity) {
            return true;
        }
        
        $rsDrivers = $driversEntity::getList([
            'filter' => [
                'ID' => array_unique($driverIds),
                'UF_STATUS' => 'active'
            ],
            'select' => ['ID', 'UF_NAME', 'UF_PHONE', 'UF_EMAIL'],
            'order' => ['UF_NAME' => 'ASC']
        ]);
        
        $drivers = [];
        while ($driver = $rsDrivers->fetch()) {
            $drivers[$driver["ID"]] = [
                "ID" => $driver["ID"],
                "NAME" => $driver["UF_NAME"],
                "PHONE" => $driver["UF_PHONE"],
                "EMAIL" => $driver["UF_EMAIL"]
            ];
        }
        
        // Добавляем информацию о водителе к каждому автомобилю
        foreach ($this->arResult["AVAILABLE_CARS"] as &$car) {
            if ($car["DRIVER_ID"] && isset($drivers[$car["DRIVER_ID"]])) {
                $car["DRIVER"] = $drivers[$car["DRIVER_ID"]];
            }
        }
        
        return true;
    }
    
    /**
     * Основной метод выполнения компонента
     */
    public function executeComponent()
    {
        // Проверяем параметры времени
        if (!$this->validateTimeParams()) {
            $this->arResult["ERRORS"] = $this->errors;
            if ($this->arParams["RETURN_DATA_ONLY"] === "Y") {
                return $this->arResult;
            }
            $this->includeComponentTemplate();
            return;
        }
        
        // Определяем кеш
        if ($this->arParams["CACHE_TYPE"] !== "N" && $this->arParams["CACHE_TIME"] > 0) {
            $cacheId = md5(serialize($this->arParams) . $this->arResult["START_TIME"] . $this->arResult["END_TIME"]);
            $cacheDir = "/car_booking_hl";
            $cache = \Bitrix\Main\Data\Cache::createInstance();
            
            if ($cache->initCache($this->arParams["CACHE_TIME"], $cacheId, $cacheDir)) {
                $this->arResult = $cache->getVars();
                if ($this->arParams["RETURN_DATA_ONLY"] === "Y") {
                    return $this->arResult;
                }
                $this->includeComponentTemplate();
                return;
            }
            
            $cache->startDataCache();
        }
        
        // Получаем данные пользователя и его должность
        if (!$this->getCurrentUserPosition()) {
            $this->arResult["ERRORS"] = $this->errors;
            if ($this->arParams["RETURN_DATA_ONLY"] === "Y") {
                return $this->arResult;
            }
            $this->includeComponentTemplate();
            return;
        }
        
        // Получаем доступные категории
        if (!$this->getAvailableComfortCategories()) {
            $this->arResult["ERRORS"] = $this->errors;
            if ($this->arParams["RETURN_DATA_ONLY"] === "Y") {
                return $this->arResult;
            }
            $this->includeComponentTemplate();
            return;
        }
        
        // Получаем автомобили
        if (!$this->getAvailableCars()) {
            $this->arResult["ERRORS"] = $this->errors;
            if ($this->arParams["RETURN_DATA_ONLY"] === "Y") {
                return $this->arResult;
            }
            $this->includeComponentTemplate();
            return;
        }
        
        // Проверяем доступность
        if (!$this->checkCarAvailability()) {
            $this->arResult["ERRORS"] = $this->errors;
            if ($this->arParams["RETURN_DATA_ONLY"] === "Y") {
                return $this->arResult;
            }
            $this->includeComponentTemplate();
            return;
        }
        
        // Получаем информацию о водителях
        $this->getDriversInfo();
        
        $this->arResult["SUCCESS"] = true;
        
        // Сохраняем кеш если нужно
        if (isset($cache)) {
            $cache->endDataCache($this->arResult);
        }
        
        // Возвращаем только данные или показываем шаблон
        if ($this->arParams["RETURN_DATA_ONLY"] === "Y") {
            return $this->arResult;
        }
        
        $this->includeComponentTemplate();
    }
}

// Создаем и выполняем компонент
$component = new CarBookingComponent();
$component->initComponent("custom:car.booking");

// Если установлен параметр возврата только данных, возвращаем результат
if (isset($arParams["RETURN_DATA_ONLY"]) && $arParams["RETURN_DATA_ONLY"] === "Y") {
    return $component->executeComponent();
} else {
    $component->executeComponent();
}