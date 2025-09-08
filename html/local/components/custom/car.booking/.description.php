<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

$arComponentDescription = array(
	"NAME" => "Бронирование служебных автомобилей",
	"DESCRIPTION" => "Компонент для бронирования служебных автомобилей с учетом должности сотрудника и доступных категорий комфорта",
	"ICON" => "/images/car_booking.gif",
	"SORT" => 10,
	"CACHE_PATH" => "Y",
	"PATH" => array(
		"ID" => "custom",
		"NAME" => "Пользовательские компоненты",
		"SORT" => 10,
		"CHILD" => array(
			"ID" => "corporate",
			"NAME" => "Корпоративные функции",
			"SORT" => 10,
		),
	),
);