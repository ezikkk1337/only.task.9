<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Loader;
use Bitrix\Highloadblock\HighloadBlockTable;

if (!Loader::includeModule('iblock')) {
    return;
}

if (!Loader::includeModule('highloadblock')) {
    return;
}

$arTypes = CIBlockParameters::GetIBlockTypes();

$arIBlocks = [];
$iblockFilter = [
    'ACTIVE' => 'Y',
];

if (isset($_REQUEST['site'])) {
    $iblockFilter['SITE_ID'] = $_REQUEST['site'];
}

$db_iblock = CIBlock::GetList(["SORT" => "ASC"], $iblockFilter);
while ($arRes = $db_iblock->Fetch()) {
    $arIBlocks[$arRes["ID"]] = "[" . $arRes["ID"] . "] " . $arRes["NAME"];
}

// Получаем список HL-блоков
$arHLBlocks = [];
$rsHLBlocks = HighloadBlockTable::getList();
while ($arHLBlock = $rsHLBlocks->fetch()) {
    $arHLBlocks[$arHLBlock['ID']] = '[' . $arHLBlock['ID'] . '] ' . $arHLBlock['NAME'];
}

$arComponentParameters = array(
    "GROUPS" => array(
        "IBLOCKS" => array(
            "NAME" => "Настройки инфоблоков",
            "SORT" => 100,
        ),
        "DISPLAY" => array(
            "NAME" => "Настройки отображения", 
            "SORT" => 200,
        ),
        "CACHE" => array(
            "NAME" => "Настройки кеширования",
            "SORT" => 300,
        )
    ),
    "PARAMETERS" => array(
        "CARS_HL_ID" => array(
            "PARENT" => "IBLOCKS",
            "NAME" => "HL-блок 'Автомобили'",
            "TYPE" => "LIST",
            "VALUES" => $arHLBlocks,
            "DEFAULT" => '',
            "ADDITIONAL_VALUES" => "Y",
            "REFRESH" => "Y",
        ),
        "DRIVERS_HL_ID" => array(
            "PARENT" => "IBLOCKS", 
            "NAME" => "HL-блок 'Водители'",
            "TYPE" => "LIST",
            "VALUES" => $arHLBlocks,
            "DEFAULT" => '',
            "ADDITIONAL_VALUES" => "Y",
            "REFRESH" => "Y",
        ),
        "POSITIONS_HL_ID" => array(
            "PARENT" => "IBLOCKS",
            "NAME" => "HL-блок 'Должности'",
            "TYPE" => "LIST", 
            "VALUES" => $arHLBlocks,
            "DEFAULT" => '',
            "ADDITIONAL_VALUES" => "Y",
            "REFRESH" => "Y",
        ),
        "BOOKINGS_IBLOCK_ID" => array(
            "PARENT" => "IBLOCKS",
            "NAME" => "Инфоблок 'Бронирования'",
            "TYPE" => "LIST",
            "VALUES" => $arIBlocks,
            "DEFAULT" => '',
            "ADDITIONAL_VALUES" => "Y", 
            "REFRESH" => "Y",
        ),
        "USER_POSITION_FIELD" => array(
            "PARENT" => "IBLOCKS",
            "NAME" => "Код пользовательского поля для должности",
            "TYPE" => "STRING",
            "DEFAULT" => "UF_USER_POSITION",
        ),
        "SHOW_DRIVER_INFO" => array(
            "PARENT" => "DISPLAY",
            "NAME" => "Показывать информацию о водителе",
            "TYPE" => "CHECKBOX",
            "DEFAULT" => "Y",
        ),
        "SHOW_CAR_CATEGORY" => array(
            "PARENT" => "DISPLAY", 
            "NAME" => "Показывать категорию комфорта",
            "TYPE" => "CHECKBOX",
            "DEFAULT" => "Y",
        ),
        "AJAX_MODE" => array(
            "PARENT" => "DISPLAY",
            "NAME" => "Включить AJAX режим",
            "TYPE" => "CHECKBOX", 
            "DEFAULT" => "N",
        ),
        "CACHE_TYPE" => array(
            "PARENT" => "CACHE",
            "NAME" => "Тип кеширования",
            "TYPE" => "LIST",
            "VALUES" => array(
                "A" => "Авто + Управляемое",
                "Y" => "Кешировать",
                "N" => "Не кешировать"
            ),
            "DEFAULT" => "A",
        ),
        "CACHE_TIME" => array(
            "PARENT" => "CACHE",
            "NAME" => "Время кеширования (сек.)",
            "TYPE" => "STRING",
            "DEFAULT" => "36000000",
        ),
    ),
);