<?php
// Heading
$_['heading_title'] = 'Оплата через НоваПей';

// Text
$_['text_extension'] = 'Extensions';
$_['text_success'] = 'Success: You have modified NovaPay Payment!';
$_['text_edit'] = 'Edit NovaPay Payment';
$_['text_novapay'] = '<a href="https://novapay.com/ua" target="_blank"><img src="/image/novapay/payment/novapay-logo.png" alt="NovaPay" title="NovaPay" style="border: 1px solid #EEEEEE;" /></a>';

$_['text_title_novapay'] = 'Оплата через НоваПей';
$_['text_vendor'] = '<a href="https://novapay.com/ua" target="_blank"><img src="/image/novapay/payment/novapay-logo.png" alt="NovaPay" title="NovaPay" style="border: 1px solid #EEEEEE;" /></a>';


// Entry
$_['entry_name'] = 'Назва модуля';
$_['entry_status'] = 'Статус';

// Error
$_['error_permission'] = 'Warning: You do not have permission to modify Novapay Payment!';
$_['error_name'] = 'Module Name must be between 3 and 64 characters!';

// Tab
$_['tab_account'] = 'API інфо';
$_['tab_order_status'] = 'Статус замовлення';
$_['tab_export_operations'] = 'Export operations';

//Settings
$_['exstension_configuration_legend'] = 'Конфігурація розширення';
$_['test_mode_conf_legend'] = 'Конфігурація для тестування/налагодження';
$_['merchant_conf_legend'] = 'Налаштування продавця';
$_['payment_conf_legend'] = 'Налаштування продавця';
$_['entry_sort_order'] = 'Порядок сортування при оформленні замовлення';
$_['entry_is_test_mode_help'] = 'Тестовий режим';
$_['is_test_mode'] = 'Тестовий режим';
$_['entry_is_log_help'] = 'Логування запитів';
$_['is_log'] = 'Логування запитів';
$_['entry_merchant_id'] = 'Ідентифікатор продавця';
$_['entry_public_key'] = 'Публічний ключ';
$_['entry_private_key'] = 'Приватний ключ';
$_['entry_success_url'] = 'URL успішної переадресаціїї';
$_['entry_fail_url'] = 'URL не успішної переадресаціїї';
$_['entry_is_hold'] = 'Утримання';

//Statuses
$_['entry_order_status_Payment_Created'] = 'В обробці';
$_['entry_order_status_Payment_Expired'] = 'Прострочено';
$_['entry_order_status_Payment_Processing'] = 'Очікування оплати';
$_['entry_order_status_Payment_Holded'] = 'На утриманні';
$_['entry_order_status_Hold_confirmed'] = 'Утримання підтверджено';
$_['entry_order_status_Hold_completed'] = 'Утримання виконано';
$_['entry_order_status_Payment_Paid'] = 'Виконано';
$_['entry_order_status_Payment_Failed'] = 'Не вдалося';
$_['entry_order_status_Payment_Voided'] = 'Повернено';
$_['entry_order_status_Payment_0'] = 'Не визначено';
$_['entry_order_status_Payment_Processing_void'] = 'Процес анулювання суми сесії';

$_['complete_name'] = 'Підтвердження утримання';
$_['refund_name'] = 'Повернення';
$_['export_operations_name'] = 'Export operations';

//Error
$_['error_merchant_id'] = "Ідентифікатор продавця обовʼязкове поле";
$_['error_public_key'] = "Публічний ключ обовʼязкове поле";
$_['error_private_key'] = "Приватний ключ обовʼязкове поле";
$_['error_success_url'] = "Success url обовʼязкове поле";
$_['error_fail_url'] = "Fail url  бовʼязкове поле";
$_['error_key'] = 'Invalid keys';
$_['entry_is_clean_cart'] = 'Clean cart before redirect';
$_['help_success_url'] = 'За замовчуванням: ';
$_['help_fail_url'] = 'За замовчуванням: ';

$_['entry_postback_url'] = 'Postback: ';

$_['error_success_url'] = 'URL-адреса для випадку успіху має містити менше 255 символів!';
$_['error_fail_url'] = 'URL-адреса для випадку невдачі має містити менше 255 символів!';
$_['entry_recipient_identifier'] = 'Ідентифікатор отримувача';

$_['entry_session_id'] = 'Ідентифікатор сесії';
$_['entry_is_hold'] = 'Утримання';
$_['entry_payment_status'] = 'Статус платежу в Новапей';
$_['entry_holded_amount'] = 'Підтвердження утримання надіслано на суму';
$_['entry_refunded_amount'] = 'Повернення надіслано на суму';
$_['entry_refund_product'] = 'Товар';
$_['entry_refund_item_id'] = 'ID товару';
$_['entry_refund_unit_price'] = 'Ціна за одиницю';
$_['entry_refund_quantity'] = 'Кількість до повернення';
$_['entry_refund_item_amount'] = 'Сума повернення';
$_['entry_refund_amount'] = 'Сума повернення';
$_['complete-hold'] = 'Запит на підтвердження утримання надіслано. Сума: %s';
$_['refund'] = 'Запит на повернення надіслано. Сума: %s';
$_['refund_banner'] = 'Часткове повернення можливе якщо Оплата замовлення була на рахунок в NovaPay';
$_['entry_refund_amount'] = 'Сума до повернення';
$_['entry_success_redirect_timeout'] = 'Час через який відбувається успішна переадресація';

$_['SystemError'] = 'Виникла системна помилка. Повторіть спробу пізніше або зверніться до служби підтримки';
$_['PublicQueryError'] = 'Дані неправильні';
$_['InvalidSignError'] = 'Невірний підпис';
$_['CorruptedRequestError'] = 'Запит невiрний';
$_['SessionNotFoundError'] = 'Сесію не знайдено або дозволений час її використання сплив!';
$_['IpAddressNotRegisteredError'] = 'Ця IP-адреса не зареєстрована на продавця';
$_['HoldMixError'] = 'Неможливо змiшувати використання холда в рiзних операцiях однiєї сесiї';
$_['WrongAmountError'] = 'Передана невiрна сума операцiї';
$_['ContragentNotFoundError'] = 'Контрагента не знайдено';
$_['UnknownPaymentError'] = 'Невідома помилка платіжної системи';
$_['WrongSessionStatusError'] = 'Невiрний статус сесії';
$_['ExpressWaybillCreationError'] = 'Помилка створення експрес-накладної';
$_['DeliveryPriceCalculationError'] = 'Помилка при розрахунку вартостi доставки';
$_['WarehouseCapacityError'] = "Обране вiддiлення не пiдтримує такий об`єм";
$_['Fatal'] = 'Виникла системна помилка. Повторіть спробу пізніше або зверніться до служби підтримки.';
$_['OperationAlreadyRefundedError'] = 'По вказаній операції вже виконано успішне повернення';
$_['RefundPeriodExpiredError'] = 'З моменту оплати минуло більше 30 днів';
$_['RefundTryLaterError'] = 'Платіж в процесі виплати на рахунок, спробуйте пізніше';
$_['RefundError'] = 'Помилка. Зверніться до підтримки за допомогою';
$_['UnsupportedProductError'] = 'Помилка. Продукт не підтримується. Зверніться до підтримки за допомогою';
$_['MultipleVoidRequestsProhibitedError'] = 'По цій операції вже виконується повернення. Повторне повернення можливе наступного дня';
$_['SessionAlreadyRefundedError'] = 'По сесії вже виконано успішне повне повернення';
$_['MerchantAccessDenied'] = 'Доступ до продавця заборонено або продавця не знайдено';
$_['hold_yes'] = 'так';
$_['hold_no'] = 'ні';