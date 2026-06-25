<?php
require_once VENDOR_PATH . 'wxgame/wxBizMsgCrypt.php';

class WxmessageController extends Parent_Controller_Web_Base {
    /**
     * 微信小程序异步通知玩家头像是否合法
     */
    public function notifyMediaCheckByTraceIdAction(){
        $notifyXmlData = file_get_contents('php://input');
        // 第三方发送消息给公众平台
        $encodingAesKey = "1fewvsYWvbg2W55BD5GcGd70iEG7w9RdT5seR3Tgmp5";
        $token = "xiaokefu";
        $appId  = 'wx038a0efc2c3b5986';
        $msg = '';
        $signature = $_GET["msg_signature"];
        $timeStamp = $_GET["timestamp"];
        $nonce = $_GET["nonce"];
        $pc = new WXBizMsgCrypt($token, $encodingAesKey, $appId);
        $errCode = $pc->decryptMsg($signature, $timeStamp, $nonce, $notifyXmlData, $msg);
        if ($errCode == 0) {
            $msgArr = json_decode(json_encode(simplexml_load_string($msg, 'SimpleXMLElement', LIBXML_NOCDATA)), true);
            M("User_Home")->notifyMediaCheckByTraceId($msgArr);
        }
        RDB()->commitMulti();
        exit("success");
    }
}
