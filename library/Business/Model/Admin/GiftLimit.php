<?php

/**
 * 限时礼包
 */
class Model_Admin_GiftLimit extends Dao_Static_ActivityGiftTimeLimit {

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
        $errorMeg = M('Admin_Validate')->validData(['activity'=>$data['activity_id']??0,'reward'=>$data['reward_detail_id']??0]);
        if(!empty($errorMeg)){
            E(-500,$errorMeg);
        }
    }

    /**
     * [saveDataBatch 批量复制新增]
     * @param $data
     * @param $row
     * @Author: Lvzhaoxing
     * @Time: 2023/10/16   17:48
     */
    public function saveDataBatch($data){
        $list = json_decode($data['data'], true);
        $this->beginTransaction();
        $ids = [];
        try {
            foreach ($list as $info){
                $row = [];
                $info['_action'] = $data['_action'];
                $this->validData($info, $row);
                $ids[] = $this->saveData($info, $row)['id'];
            }
            $this->commit();
        } catch (Exception $e) {
            $this->rollBack();
            E(-500, '操作数据失败:'.$e->getMessage());
        }
        return ['id'=>$ids];
    }

    /**
     * [saveData 保存消息数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data, $row){
        $id = $data['id']??0;
        $saveData = [
            'title' => $data['title']??(!empty($row)?$row['title']:''),
            'activity_id' => $data['activity_id']??(!empty($row)?$row['activity_id']:0),
            'type' => $data['type']??(!empty($row)?$row['type']:0),
            'start_time' => $data['start_time']??(!empty($row)?$row['start_time']:0),
            'end_time' => $data['end_time']??(!empty($row)?$row['end_time']:0),
            'reward_detail_id' => $data['reward_detail_id']??(!empty($row)?$row['reward_detail_id']:0),
            'buy_type' => $data['buy_type']??(!empty($row)?$row['buy_type']:0),
            'price' => $data['price']??(!empty($row)?$row['price']:99999),
            'discount' => $data['discount']??(!empty($row)?$row['discount']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'tag' => $data['tag']??(!empty($row)?$row['tag']:0),
            'limit_num' => $data['limit_num']??(!empty($row)?$row['limit_num']:0),
        ];
        if(!empty($row)){//编辑或者同步存在数据
            $saveData['update_time'] = tt_time();
            $bol = $this->update($saveData, "id=?", [$id]);
            if($bol === false){
                E("修改数据失败");
            }
        }else{
            $saveData['create_time'] = tt_time();
            if(!empty($data['id'])){//自定义ID
                $saveData['id'] = $id;
            }
            $id = $this->insert($saveData);
            if(!$id){
                E("新增数据失败");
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
        Static_ResetData::giftlimit($id);
    }
}
