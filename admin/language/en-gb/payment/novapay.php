<?php
// Heading
$_['heading_title'] = 'Payment through NovaPay';

// Text
$_['text_extension'] = 'Extensions';
$_['text_success'] = 'Success: You have modified NovaPay Payment!';
$_['text_edit'] = 'Edit NovaPay Payment';
$_['text_novapay'] = '<a href="https://novapay.com/ua" target="_blank"><img src="/image/novapay/payment/novapay-logo.png" alt="NovaPay" title="NovaPay" style="border: 1px solid #EEEEEE;" /></a>';

$_['text_title_novapay'] = 'Payment through NovaPay';
$_['text_vendor'] = '<a href="https://novapay.com/ua" target="_blank"><img src="/image/novapay/payment/novapay-logo.png" alt="NovaPay" title="NovaPay" style="border: 1px solid #EEEEEE;" /></a>';

// Entry
$_['entry_name'] = 'Module Name';
$_['entry_status'] = 'Status';

// Error
$_['error_permission'] = 'Warning: You do not have permission to modify NovaPay Payment!';
$_['error_name'] = 'Module Name must be between 3 and 64 characters!';

// Tab
$_['tab_account'] = 'API info';
$_['tab_order_status'] = 'Order status';
$_['tab_export_operations'] = 'Export operations';

//Settings
$_['exstension_configuration_legend'] = 'Exstension configuration';
$_['test_mode_conf_legend'] = 'Test/debug configuration';
$_['merchant_conf_legend'] = 'Merchant configuration';
$_['payment_conf_legend'] = 'Merchant configuration';
$_['entry_sort_order'] = 'Checkout sort order';
$_['entry_is_test_mode_help'] = 'Test mode';
$_['is_test_mode'] = 'Test mode';
$_['entry_is_log_help'] = 'Log requests/responses (system/storage/logs/novapay_payment.log)';
$_['is_log'] = 'Log requests/responses';
$_['entry_merchant_id'] = 'Merchant Id';
$_['entry_public_key'] = 'Public key';
$_['entry_private_key'] = 'Private key';
$_['entry_success_url'] = 'Success URL';
$_['entry_fail_url'] = 'Failed URL';
$_['entry_is_hold'] = 'Hold';

//Statuses
$_['entry_order_status_Payment_Created'] = 'Payment Created';
$_['entry_order_status_Payment_Expired'] = 'Payment Expired';
$_['entry_order_status_Payment_Processing'] = 'Payment Processing';
$_['entry_order_status_Payment_Holded'] = 'Payment Holded';
$_['entry_order_status_Hold_confirmed'] = 'Payment Hold Confirmed';
$_['entry_order_status_Hold_completed'] = 'Payment Hold Completed';
$_['entry_order_status_Payment_Paid'] = 'Payment Paid';
$_['entry_order_status_Payment_Failed'] = 'Payment Failed';
$_['entry_order_status_Payment_Voided'] = 'Payment Voided';
$_['entry_order_status_Payment_Processing_void'] = 'Payment processing void';
$_['entry_order_status_Payment_0'] = 'undefined';


$_['complete_name'] = 'Confirm hold';
$_['refund_name'] = 'Refund';
$_['export_operations_name'] = 'Export operations';

//Error
$_['error_merchant_id'] = 'Merchant id required';
$_['error_public_key'] = 'Public key required';
$_['error_private_key'] = 'Private key required';
$_['error_success_url'] = 'Success url required';
$_['error_fail_url'] = 'Fail url required';
$_['error_key'] = 'Invalid keys';
$_['entry_is_clean_cart'] = 'Clean cart before redirect';
$_['help_success_url'] = 'Default: ';
$_['help_fail_url'] = 'Default: ';
$_['entry_postback_url'] = 'Postback: ';

$_['error_success_url'] = 'Success URL must be less than 255 characters!';
$_['error_fail_url'] = 'Fail URL must be less than 255 characters!';
$_['entry_recipient_identifier'] = 'Recipient identifier';
$_['entry_session_id'] = 'Recipient identifier';
$_['entry_is_hold'] = 'Hold';
$_['entry_payment_status'] = 'Novapay payment status';
$_['entry_holded_amount'] = 'Hold confirmation sent for the amount of';
$_['entry_refunded_amount'] = 'Refund sent for the amount of';
$_['entry_refund_product'] = 'Product';
$_['entry_refund_item_id'] = 'Product ID';
$_['entry_refund_unit_price'] = 'Price';
$_['entry_refund_quantity'] = 'Qty';
$_['entry_refund_item_amount'] = 'Refund amount';
$_['entry_refund_amount'] = 'Refund amount';
$_['complete-hold'] = 'Request for hold confirmation sent. Amount: %s';
$_['refund'] = 'Request for refund sent. Amount: %s';
$_['refund_banner'] = 'A partial refund is possible if the order payment was on the account in NovaPay';
$_['entry_success_redirect_timeout'] = 'Time after which a successful redirection occurs';

$_['SystemError'] = 'System error. Please try again later or contact support';
$_['PublicQueryError'] = 'Invalid data';
$_['InvalidSignError'] = 'Invalid signature';
$_['CorruptedRequestError'] = 'Request is incorrect';
$_['SessionNotFoundError'] = 'Session not found or allowed usage time expired!';
$_['IpAddressNotRegisteredError'] = 'Ip-address not registered for this merchant error';
$_['HoldMixError'] = 'It is impossible to mix the use of a hold in different operations of one session';
$_['WrongAmountError'] = 'Transferred operation amount is incorrect';
$_['ContragentNotFoundError'] = 'Contragent not found';
$_['UnknownPaymentError'] = 'Unknown payment system error';
$_['WrongSessionStatusError'] = 'Invalid session status';
$_['ExpressWaybillCreationError'] = 'Error creating express waybill';
$_['DeliveryPriceCalculationError'] = 'Error in calculating delivery cost';
$_['WarehouseCapacityError'] = 'The selected branch does not support such a volume';
$_['Fatal'] = 'System error. Please try again later or contact support.';
$_['OperationAlreadyRefundedError'] = 'Operations already refunded';
$_['RefundPeriodExpiredError'] = 'Refund period expired';
$_['RefundTryLaterError'] = 'Refund error, try later';
$_['RefundError'] = 'Refund error';
$_['UnsupportedProductError'] = 'Unsupported product error';
$_['MultipleVoidRequestsProhibitedError'] = 'Multiple VOID requests are prohibited';
$_['SessionAlreadyRefundedError'] = 'Session already refunded';
$_['MerchantAccessDenied'] = 'Access to the merchant is denied or the merchant was not found';
$_['Order not found'] = 'Order not found';
$_['hold_yes'] = 'yes';
$_['hold_no'] = 'no';