<?php
namespace Opencart\Admin\Model\Extension\Novapay\Payment;

class Novapay extends \Opencart\System\Engine\Model {

    public function install(): void {

		$this->load->model('setting/setting');
		$this->model_setting_setting->editSetting('payment_novapay', [
			'payment_novapay_payment_Payment_Created_status_id' => 1,
			'payment_novapay_payment_Payment_Expired_status_id'=> 14,
			'payment_novapay_payment_Payment_Processing_status_id'=> 2,
			'payment_novapay_payment_Payment_Holded_status_id'=> 15,
            'payment_novapay_payment_Payment_Hold_confirmed_status_id'=> 15,
			'payment_novapay_payment_Payment_Paid_status_id'=> 5,
			'payment_novapay_payment_Payment_Failed_status_id'=> 10,
			'payment_novapay_payment_Payment_Voided_status_id'=> 16,
            'payment_novapay_payment_success_url' => '',
            'payment_novapay_payment_fail_url' => '',
            'payment_novapay_payment_success_redirect_timeout' => 5,
		]);

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "novapay_payment` (
          `novapay_id` int(11) NOT NULL AUTO_INCREMENT,
          `session_id` varchar(255) COLLATE utf8_bin NOT NULL,
          `order_id` int(11) NOT NULL,
          `is_hold` int(1),
          `holded_amount` decimal(15,4) DEFAULT NULL,
          `refunded_amount` decimal(15,4) DEFAULT NULL,
          `refund_details` text DEFAULT NULL,
          `transaction_id` int(11),
          PRIMARY KEY (`novapay_id`)
        ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        $query = $this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "novapay_payment`");
        $columns = array_column($query->rows, 'Field');

        foreach (['holded_amount', 'refunded_amount', 'transaction_id'] as $column) {
            if (!in_array($column, $columns, true)) {
                $this->db->query("ALTER TABLE `" . DB_PREFIX . "novapay_payment` ADD `" . $column . "` decimal(15,4) DEFAULT NULL");
            }
        }

        if (!in_array('refund_details', $columns, true)) {
            $this->db->query("ALTER TABLE `" . DB_PREFIX . "novapay_payment` ADD `refund_details` text DEFAULT NULL");
        }

        foreach ($query->rows as $column) {
            if ($column['Field'] === 'order_id' && preg_match('/^int\(255\)(?:\s|$)/i', $column['Type'])) {
                $this->db->query("ALTER TABLE `" . DB_PREFIX . "novapay_payment` MODIFY `order_id` int(11) NOT NULL");
                break;
            }
        }

        // Create table
        // $this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "novapay` ...");

        $this->load->model('setting/event');

        $this->model_setting_event->addEvent([
            'code'        => 'novapay_payment_checkout_css',
            'description' => 'Load custom extension CSS on checkout page',
            'trigger'     => 'catalog/controller/checkout/checkout/before',
            'action'      => 'extension/novapay/payment/novapay.addStyle',
            'status'      => 1,
            'sort_order'  => 1
        ]);
    }

    public function uninstall(): void {
        // Delete settings
        $this->db->query("DELETE FROM `" . DB_PREFIX . "setting` WHERE code = 'payment_novapay'");

        // Delete table
        // $this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "novapay_payment`");

        $this->load->model('setting/event');
        $this->model_setting_event->deleteEventByCode('novapay_payment_checkout_css');
    }

    public function getData(): array {
        $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "setting WHERE code = 'payment_novapay'");
        return $query->rows;
    }

}
