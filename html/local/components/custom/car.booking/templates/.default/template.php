<?php if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die(); ?>

<?php
// Подключение CSS стилей
$APPLICATION->SetAdditionalCSS($templateFolder."/style.css");
?>

<div class="car-booking-component">
    <?php if (!empty($arResult["ERRORS"])): ?>
        <div class="car-booking-errors">
            <h3>Ошибки:</h3>
            <ul>
                <?php foreach ($arResult["ERRORS"] as $error): ?>
                    <li class="error"><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php elseif (isset($arResult["SUCCESS"]) && $arResult["SUCCESS"]): ?>
        
        <div class="car-booking-info">
            <h2>Доступные автомобили для бронирования</h2>
            
            <div class="booking-period">
                <strong>Период бронирования:</strong>
                с <?= htmlspecialchars($arResult["START_TIME"]) ?>
                по <?= htmlspecialchars($arResult["END_TIME"]) ?>
            </div>
            
            <?php if (!empty($arResult["USER_POSITION_NAME"])): ?>
                <div class="user-position">
                    <strong>Ваша должность:</strong> <?= htmlspecialchars($arResult["USER_POSITION_NAME"]) ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($arResult["AVAILABLE_CATEGORIES"])): ?>
                <div class="available-categories">
                    <strong>Доступные категории комфорта:</strong>
                    <?= implode(", ", array_map('htmlspecialchars', $arResult["AVAILABLE_CATEGORIES"])) ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($arResult["AVAILABLE_CARS"])): ?>
            <div class="available-cars">
                <h3>Список доступных автомобилей (<?= count($arResult["AVAILABLE_CARS"]) ?>):</h3>
                
                <div class="cars-list">
                    <?php foreach ($arResult["AVAILABLE_CARS"] as $car): ?>
                        <div class="car-item" data-car-id="<?= $car["ID"] ?>">
                            <div class="car-header">
                                <h4 class="car-name"><?= htmlspecialchars($car["NAME"]) ?></h4>
                                <?php if ($arParams["SHOW_CAR_CATEGORY"] === "Y" && !empty($car["COMFORT_CATEGORY"])): ?>
                                    <span class="car-category">
                                        Категория: <?= htmlspecialchars($car["COMFORT_CATEGORY"]) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($arParams["SHOW_DRIVER_INFO"] === "Y" && !empty($car["DRIVER"])): ?>
                                <div class="driver-info">
                                    <strong>Водитель:</strong> <?= htmlspecialchars($car["DRIVER"]["NAME"]) ?>
                                    <?php if (!empty($car["DRIVER"]["PHONE"])): ?>
                                        <br><strong>Телефон:</strong> 
                                        <a href="tel:<?= htmlspecialchars($car["DRIVER"]["PHONE"]) ?>">
                                            <?= htmlspecialchars($car["DRIVER"]["PHONE"]) ?>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($car["DRIVER"]["EMAIL"])): ?>
                                        <br><strong>Email:</strong> 
                                        <a href="mailto:<?= htmlspecialchars($car["DRIVER"]["EMAIL"]) ?>">
                                            <?= htmlspecialchars($car["DRIVER"]["EMAIL"]) ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="car-actions">
                                <button type="button" class="btn btn-primary car-book-btn" 
                                        data-car-id="<?= $car["ID"] ?>"
                                        data-car-name="<?= htmlspecialchars($car["NAME"]) ?>"
                                        data-start-time="<?= htmlspecialchars($arResult["START_TIME"]) ?>"
                                        data-end-time="<?= htmlspecialchars($arResult["END_TIME"]) ?>">
                                    Забронировать
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="no-cars-available">
                <h3>К сожалению, на указанное время нет доступных автомобилей</h3>
                <p>Попробуйте выбрать другое время или обратитесь к администратору.</p>
            </div>
        <?php endif; ?>
        
    <?php endif; ?>
</div>



<script>
document.addEventListener('DOMContentLoaded', function() {
    const bookButtons = document.querySelectorAll('.car-book-btn');
    
    bookButtons.forEach(function(button) {
        button.addEventListener('click', function() {
            const carId = this.getAttribute('data-car-id');
            const carName = this.getAttribute('data-car-name');
            const startTime = this.getAttribute('data-start-time');
            const endTime = this.getAttribute('data-end-time');
            
            if (confirm('Забронировать автомобиль "' + carName + '" на период с ' + startTime + ' по ' + endTime + '?')) {
                // Здесь можно добавить AJAX запрос для создания бронирования
                alert('Функция бронирования будет реализована после создания соответствующих инфоблоков.');
            }
        });
    });
});
</script>