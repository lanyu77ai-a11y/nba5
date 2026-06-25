<?php

/**
 * @Notes:卡册球员
 * @Interface Model_Admin_CardBookMember
 * @author: Lvzhaoxing
 * @Time: 2023/7/26   17:49
 */
class Model_Admin_CardBookMember extends Dao_Static_CardBookMember {
    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_CardBookMember');
    }
    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data, &$row){
        $row = $this->dao->find('card_id=?', [$data['card_id']]);
        $errorMeg = M('Admin_Validate')->validData(['reward'=>$data['reward_detail_id']??0, 'card'=>$data['card_id']??0]);
        if(!empty($errorMeg)){
            throw new Exception($errorMeg);
        }

        if(isset($data['card_id']) && !empty($data['card_id']) && isset($data['id']) && $data['id'] <= 0){//编辑状态下不判定
            $count = Dao('Static_CardBookMember')->count('card_id=?', [$data['card_id']]);
            if($count >= 1){
                throw new Exception("卡牌已存在:".$data['card_id']);
            }
        }
    }
    /**
     * [saveData 保存明细数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data, $row){
        $id = intval($row['id']??0);
        $detailRow = [];
        $saveData = [
            'card_book_id' => $data['card_book_id']??(!empty($detailRow)?$detailRow['card_book_id']:0),
            'card_id' => $data['card_id']??(!empty($detailRow)?$detailRow['card_id']:0),
            'reward_detail_id' => $data['reward_detail_id']??(!empty($detailRow)?$detailRow['reward_detail_id']:0),
            'state' => $data['state']??(!empty($detailRow)?$detailRow['state']:0),
            'sort' => $data['sort']??(!empty($detailRow)?$detailRow['sort']:0),
        ];
    	if(!empty($row)){
            $bol = $this->dao->update($saveData, "id=?", [$id]);
            if($bol === false){

                throw new Exception("修改数据失败");
            }
        }else{
            if(!empty($id)){//没有复合主键，只能根据id拿
                $saveData['id'] = $data['id'];
            }
            $id = $this->dao->insert($saveData);
            if(!$id){
                throw new Exception("插入数据失败");
            }
        }
        //Static_ResetData::cardbook($saveData['card_book_id']);//事务中，DB未提交查不到
    }
}
