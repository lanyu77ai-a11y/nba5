<?php
/**
 * 触发礼包
 */
class Model_Admin_ActivityTriggerGift extends Dao_Static_ActivityTriggerGift {
    private $dao = null;
    private $maxId = 1000001;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_ActivityTriggerGift');
    }
    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data, &$row){
        $row = $this->dao->findById($data['id']??0);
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
        $errorMeg = M('Admin_Validate')->validData(['reward'=>$data['reward_detail_id']??0]);
        if(!empty($errorMeg)){
            E(-500,$errorMeg);
        }
    }

    /**
     * [saveData 保存数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data, $row){
        $id = $data['id']??0;
        $saveData = [
            'type' => $data['type']??(!empty($row)?$row['type']:0),
            'sub_type' => $data['sub_type']??(!empty($row)?$row['sub_type']:0),
            'title'=> $data['title']??(!empty($row)?$row['title']:''),
            'content_1'=> $data['content_1']??(!empty($row)?$row['content_1']:''),
            'content_2'=> $data['content_2']??(!empty($row)?$row['content_2']:''),
            'buy_type' => $data['buy_type']??(!empty($row)?$row['buy_type']:0),
            'init_price' => $data['init_price']??(!empty($row)?$row['init_price']:0),
            'price'=> $data['price']??(!empty($row)?$row['price']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
            'icon' => $data['icon']??(!empty($row)?$row['icon']:''),
            'image' => $data['image']??(!empty($row)?$row['image']:''),
            'image_bg' => $data['image_bg']??(!empty($row)?$row['image_bg']:''),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'expire_seconds' => $data['expire_seconds']??(!empty($row)?$row['expire_seconds']:0),
            'channel_condition' => $data['channel_condition']??(!empty($row)?$row['channel_condition']:''),
            'server_type' => $data['server_type']??(!empty($row)?$row['server_type']:0),
            'add_exp' => $data['add_exp']??(!empty($row)?$row['add_exp']:0),
            'reduce_exp' => $data['reduce_exp']??(!empty($row)?$row['reduce_exp']:0),
            'need_exp' => $data['need_exp']??(!empty($row)?$row['need_exp']:0),
            'reward_detail_id' => $data['reward_detail_id']??(!empty($row)?$row['reward_detail_id']:0),
        ];
        $this->beginTransaction();
        try {
            if(!empty($row)){//编辑或者同步存在数据
                $bol = $this->dao->update($saveData, "id=?", [$id]);
                if($bol === false){
                    throw new Exception("修改数据失败");
                }
            }else{
                if(!empty($data['id'])){//自定义ID
                    $saveData['id'] = $id;
                }else{
                    $maxId = $this->getMaxId();
                    if($maxId < $this->maxId){
                        $saveData['id'] = $this->maxId;
                    }
                }
                $saveData['create_time'] = time();
                $id = $this->dao->insert($saveData);
                if(!$id){
                    throw new Exception("新增数据失败");
                }
            }
            //区服限定
            $serverRelationList = json_decode($data['server_relation'], 1);
            foreach ($serverRelationList as &$info){
                $info['relation_id'] = $id;
            }
            if(empty($serverRelationList)){//全取消或未设定
                $serverRelationList = [['relation_id'=>$id]];
            }
            /** @Var Model_Admin_ServerRelation $serverRelationModel*/
            $serverRelationModel = M('Admin_ServerRelation');
            $serverRelationModel->saveData($serverRelationList, 4, $data['server_type']);
            //类型
            if(isset($data['activity_trigger_gift_type'])){
                $triggerTypeList = json_decode($data['activity_trigger_gift_type'], 1);
                if(!empty($triggerTypeList)){
                    M('Admin_ActivityTriggerGiftType')->saveData($triggerTypeList, $saveData['type']);
                }
            }
            $this->commit();
        } catch (Exception $e) {
            $this->rollBack();
            E(-500, '操作数据失败:'.$e->getMessage());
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
        Static_ResetData::activityTriggerGift($id);
    }
}
