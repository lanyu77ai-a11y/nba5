<?php
class Model_Repair_Message extends Model_User_Base {

    /**
     * @desc 删除邮件模版
     */
    public function delMessageList() {

        $tmpModel = [1=>3001, 2=>3002, 3=>3003, 4=>3004];
        foreach($tmpModel as $messageId){
            Redis('Message')->delMessageList($messageId);
            Redis()->commitMulti();
        }
        echo "ok\n";
    }
}
