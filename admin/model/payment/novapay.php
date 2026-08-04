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
			'payment_novapay_payment_Payment_Paid_status_id'=> 5,
			'payment_novapay_payment_Payment_Failed_status_id'=> 10,
			'payment_novapay_payment_Payment_Voided_status_id'=> 16,
            'payment_novapay_payment_is_clean_cart' => 1,
            'payment_novapay_payment_success_url' => '',
            'payment_novapay_payment_fail_url' => ''
		]);

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "novapay_payment` (
          `novapay_id` int(11) NOT NULL AUTO_INCREMENT,
          `session_id` varchar(255) COLLATE utf8_bin NOT NULL,
          `order_id` varchar(255) COLLATE utf8_bin NOT NULL,
          `is_hold` int(1),
          PRIMARY KEY (`novapay_id`)
        )");

        // Create table
        // $this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "novapay` ...");
    }

    public function uninstall(): void {
        // Delete settings
        $this->db->query("DELETE FROM `" . DB_PREFIX . "setting` WHERE code = 'payment_novapay'");

        // Delete table
        // $this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "novapay_payment`");
    }

    public function getData(): array {
        $query = $this->db->query("SELECT * FROM " . DB_PREFIX . "setting WHERE code = 'payment_novapay'");
        return $query->rows;
    }

}
