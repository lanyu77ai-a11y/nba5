<?php

/**
 * 连锁礼包
 */
class Model_Admin_Chains extends Dao_Static_ActivityGiftChains {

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
        $errorMeg = M('Admin_Validate')->validData([
            'activity'=>$data['activity_id']??0,
            'reward'=>$data['reward_detail_id']??0,
            'reward@2'=>$data['extra_regular_reward']??0,
            'reward@3'=>$data['extra_rare_reward']??0
        ]);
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
            foreach ($list as $idx => $info){
                $row = [];
                $info['_action'] = $data['_action'];
                $this->validData($info, $row);
                $newID = $this->saveData($info, $row)['id'];
                $ids[] = $newID;
            }
            $this->commit();
        } catch (Exception $e) {
            $this->rollBack();
            E(-500, '操作数据失败:'.$e->getMessage());
        }
        try {//修改next_id
            $lastId = max($ids);
            foreach ($ids as $idx => $id){
                if($lastId == $id){//最后一个不做处理
                    continue;
                }
                $row = $this->findById($id);
                $data = $row;
                $data['next_id'] = $ids[$idx+1];
                $this->saveData($data, $row);
            }
            $this->commit();
        } catch (Exception $e) {
            $this->rollBack();
            E(-500, '数据新增成功，修改next_id失败，需手动修改:'.$e->getMessage());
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
            'image' => $data['image']??(!empty($row)?$row['image']:''),
            'item_image' => $data['item_image']??(!empty($row)?$row['item_image']:''),
            'cost_type' => $data['cost_type']??(!empty($row)?$row['cost_type']:0),
            'cost' => $data['cost']??(!empty($row)?$row['cost']:999999),
            'reward_detail_id' => $data['reward_detail_id']??(!empty($row)?$row['reward_detail_id']:0),
            'extra_regular_reward' => $data['extra_regular_reward']??(!empty($row)?$row['extra_regular_reward']:0),
            'extra_regular_num_weight' => $data['extra_regular_num_weight']??(!empty($row)?$row['extra_regular_num_weight']:'[]'),
            'extra_regular_weight' => $data['extra_regular_weight']??(!empty($row)?$row['extra_regular_weight']:'[]'),
            'extra_rare_reward' => $data['extra_rare_reward']??(!empty($row)?$row['extra_rare_reward']:0),
            'extra_rare_weight' => $data['extra_rare_weight']??(!empty($row)?$row['extra_rare_weight']:'[]'),
            'next_id' => $data['next_id']??(!empty($row)?$row['next_id']:0),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'desc' => $data['desc']??(!empty($row)?$row['desc']:''),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
        ];
        if(!empty($row)){//编辑或者同步存在数据
            $bol = $this->update($saveData, "id=?", [$id]);
            if($bol === false){
                throw new Exception("修改数据失败");
            }
        }else{
            if(!empty($data['id'])){//自定义ID
                $saveData['id'] = $id;
            }
            $id = $this->insert($saveData);
            if(!$id){
                throw new Exception("新增数据失败");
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
        Static_ResetData::chains($id);
    }
}
