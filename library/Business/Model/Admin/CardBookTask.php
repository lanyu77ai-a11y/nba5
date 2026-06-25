<?php
/**
 * 卡册积分
 */
class Model_Admin_CardBookTask extends Dao_Static_CardBookTask {

    public function __construct() {
        parent::__construct();
    }

    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data, &$row){
        $row = $this->findById($data['id']??0);
        switch ($data['_action']){
            case 'add':
            case 'copy':
                if(!empty($row)){
                    E(-500,'当前ID已被占用：'.$data['id']);
                }
                break;
            case 'edit'://仅修改
                if(empty($row)){
                    E(-500,'数据不存在');
                }
                break;
        }
        $errorMeg = M('Admin_Validate')->validData(['reward'=>$data['reward_detail_id']??0, 'card_book'=>$data['card_book_id']??0]);
        if(!empty($errorMeg)){
            E(-500,$errorMeg);
        }
    }
   
    /**
     * [saveData 保存消息数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @param    [type]       $row  [空则是推送新增]
     * @return   [type]             [description]
     */
    public function saveData($data, $row){
        $id = $data['id']??0;
        $saveData = [
            'card_book_id'=> $data['card_book_id']??(!empty($row)?$row['card_book_id']:0),
            'num'=> $data['num']??(!empty($row)?$row['num']:0),
            'score' => $data['score']??(!empty($row)?$row['score']:0),
            'reward_detail_id' => $data['reward_detail_id']??(!empty($row)?$row['reward_detail_id']:0),
            'bufftype' => $data['bufftype']??(!empty($row)?$row['bufftype']:0),
            'buffid' => $data['buffid']??(!empty($row)?$row['buffid']:0),
            'is_chest' => $data['is_chest']??(!empty($row)?$row['is_chest']:0),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
        ];
        if(!empty($row)){//编辑或者同步存在数据
            $bol = $this->update($saveData, "id=?", [$id]);
            if($bol === false){
                E(-500, '修改数据失败');
            }
        }else{
            if(!empty($data['id'])){//自定义ID
                $saveData['id'] = $id;
            }
            $id = $this->insert($saveData);
            if(!$id){
                E(-500, '新增数据失败');
            }
        }
        return ['id'=>$id];
    }

    /**
     * [clearCache 清除缓存]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $id [description]
     * @return   [type]           [description]
     */
    public function clearCache($id){
        Static_ResetData::cardbooktask($id);
    }
}
