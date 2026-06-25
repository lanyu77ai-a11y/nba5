<?php

/**
 * @Notes:区服限定
 * @Interface Model_Admin_ActivityTriggerGiftType
 * @author: Lvzhaoxing
 * @Time: 2023/6/28   15:51
 */
class Model_Admin_ActivityTriggerGiftType extends Dao_Static_ActivityTriggerGiftType {
    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_ActivityTriggerGiftType');
    }


    /**
     * [saveData 保存区服限定数据]
     * @Author: Lvzhaoxing
     * @Time: 2023/6/28   20:07
     */
    public function saveData($data, $type){
        $row = $this->dao->find('type=?', [$type]);
        if(empty($row)){
            E(-500,'数据不存在');
        }else{
            $saveData = [
                'loop_num' => $data['loop_num']??0,
                'day_limit_num' => $data['day_limit_num']??0,
            ];
            $this->dao->update($saveData, 'id=?', [$row['id']]);
        }
    }
}
