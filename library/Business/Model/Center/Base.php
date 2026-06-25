<?php
class Model_Center_Base {
    private function sign($data) {
        return M('Common_Sign', C('CENTER_CONFIG.private_key'))->getSign($data);
    }

    protected function send($path, $data) {
        $data['sign'] = $this->sign($data);
        $jsonResult = tt_send_post(C('CENTER_CONFIG.url').$path, $data);
        $result = json_decode($jsonResult, true);
        if (isset($result['status']) && !$result['status'] && $result['result']) {
            return $result['result'];
        }

        E(Constant_Status::NETWORK_ERROR);
    }
}