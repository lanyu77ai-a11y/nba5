<?php

/**
 * 卡包商城
 */
class Model_Admin_CardShop extends Dao_Static_CardShop {
    private $maxId = 1000001;
    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_CardShop');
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
            case 'sync'://存在则修改，不存在则新增
                break;
        }
        $errorMeg = '';
        switch ($data['cost_type']??0){
            case 100:
                $errorMeg = M('Admin_Validate')->validData(['item'=>$data['cost_item_id']??0]);
                break;
        }
        if(!empty($errorMeg)){
            E(-500,$errorMeg);
        }
        switch ($data['type']??0){
            case 3:
                $errorMeg = M('Admin_Validate')->validData(['activity'=>$data['activity_id']??0]);
                break;
        }
        if(!empty($errorMeg)){
            E(-500,$errorMeg);
        }
    }

    /**
     * [saveData 保存活动数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data, $row){
        $id = $data['id']??0;
        $saveData = [
            'shop_type' => $data['shop_type']??(!empty($row)?$row['shop_type']:0),
            'type' => $data['type']??(!empty($row)?$row['type']:0),
            'sub_type' => $data['sub_type']??(!empty($row)?$row['sub_type']:0),
            'activity_id' => $data['activity_id']??(!empty($row)?$row['activity_id']:0),
            'title_id' => $data['title_id']??(!empty($row)?$row['title_id']:''),
            'title' => $data['title']??(!empty($row)?$row['title']:''),
            'icon' => $data['icon']??(!empty($row)?$row['icon']:''),
            'image' => $data['image']??(!empty($row)?$row['image']:''),
            'small_image' => $data['small_image']??(!empty($row)?$row['small_image']:''),
            'cost_type' => $data['cost_type']??(!empty($row)?$row['cost_type']:0),
            'cost_item_id' => $data['cost_item_id']??(!empty($row)?$row['cost_item_id']:0),
            'item_diamond_num' => $data['item_diamond_num']??(!empty($row)?$row['item_diamond_num']:0),
            'cost' => $data['cost']??(!empty($row)?$row['cost']:0),
            'cost_ten' => $data['cost_ten']??(!empty($row)?$row['cost_ten']:0),
            'free_count' => $data['free_count']??(!empty($row)?$row['free_count']:0),
            'day_loop_free_count' => $data['day_loop_free_count']??(!empty($row)?$row['day_loop_free_count']:0),
            'half_count' => $data['half_count']??(!empty($row)?$row['half_count']:0),
            'day_loop_half_count' => $data['day_loop_half_count']??(!empty($row)?$row['day_loop_half_count']:0),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'user_max_type' => $data['user_max_type']??(!empty($row)?$row['user_max_type']:0),
            'user_max_num' => $data['user_max_num']??(!empty($row)?$row['user_max_num']:0),
            'start_time' => $data['start_time']??(!empty($row)?$row['start_time']:0),
            'end_time' => $data['end_time']??(!empty($row)?$row['end_time']:0),
            'bingo_type' => $data['bingo_type']??(!empty($row)?$row['bingo_type']:0),
            'bingo' => $data['bingo']??(!empty($row)?$row['bingo']:0),
            'debingo' => $data['debingo']??(!empty($row)?$row['debingo']:0),
            'bingo_des' => $data['bingo_des']??(!empty($row)?$row['bingo_des']:0),
            'normal_bingo' => $data['normal_bingo']??(!empty($row)?$row['normal_bingo']:0),
            'normal_bingo_des' => $data['normal_bingo_des']??(!empty($row)?$row['normal_bingo_des']:0),
            'description' => $data['description']??(!empty($row)?$row['description']:''),
            'extra' => $data['extra']??(!empty($row)?$row['extra']:''),
            'server_type' => $data['server_type']??(!empty($row)?$row['server_type']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
            'is_allow_reset' => $data['is_allow_reset']??(!empty($row)?$row['is_allow_reset']:0),
        ];
        $this->beginTransaction();
        try {
            if(!empty($row)){//编辑或者同步存在数据
                $saveData['update_time'] = time();
                $bol = $this->dao->update($saveData, "id=?", [$id]);
                if($bol === false){
                    throw new Exception("修改数据失败");
                }
            }else{
                if(!empty($data['id'])){//自定义ID
                    $saveData['id'] = $id;
                }else{
                    $maxId = $this->dao->getMaxId();
                    if($maxId < $this->maxId){
                        $saveData['id'] = $this->maxId;
                    }
                }
                $saveData['create_time'] = time();
                $id = $this->dao->insert($saveData);
                if($id <= 0){
                    throw new Exception("新增数据失败");
                }
            }
            if(isset($data['detail_data']) && !empty($data['detail_data'])){//detail数据
                $detailSaveField = [//定义要修改的字段
                    'shop_id',
                    'detail_index',
                    'version',
                    'type',
                    'card_type',
                    'title',
                    'card_id',
                    'num',
                    'weight',
                    'rare_weight',
                    'normal_weight',
                    'sort',
                    'state',
                ];
                $cardShopDetailModel = Dao('Static_CardShopDetail');
                $cardModel = Dao('Static_Card');
                $detailData = json_decode($data['detail_data'], 1);
                foreach ($detailData as $key => $value) {
                    $keys = array_keys($value);
                    foreach ($keys as $field) {
                        if(!in_array($field, $detailSaveField) && $field !='id'){
                            unset($value[$field]);
                        }
                    }
                    $value['shop_id'] = $id;
                    if(!empty($value['card_id'])){//检测武将
                        $cardRow = $cardModel->findById($value['card_id']);
                        if(empty($cardRow)){
                            throw new Exception("卡牌不存在:".$value['card_id']);
                        }
                    }
                    unset($value['id']);
                    $shopDetailDetailInfo = $cardShopDetailModel->find('shop_id=? and detail_index=?', [$id, $value['detail_index']]);
                    if(!empty($shopDetailDetailInfo)){
                        $bol = $cardShopDetailModel->updateById($shopDetailDetailInfo['id'], $value);
                        if($bol !== false){
                            $bol = true;
                        }
                    }else{
                        $maxId = $cardShopDetailModel->getMaxId();
                        if($maxId < $this->maxId){
                            $value['id'] = $this->maxId;
                        }
                        $bol = $cardShopDetailModel->insert($value);
                    }
                    if($bol <=0){
                        throw new Exception("卡包商城明细操作失败");
                    }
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
            $serverRelationModel->saveData($serverRelationList, Constant_Param::SERVER_RELATION_CARD_SHOP, $data['server_type']);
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
        Static_ResetData::cardshop($id);
    }
}
