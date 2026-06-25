<?php

/**
 * 商店
 */
class Model_Admin_Shop extends Dao_Static_Shop {
    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_Shop');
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
        $errorMeg = M('Admin_Validate')->validData(['activity'=>$data['activity_id']??0]);
        if(!empty($errorMeg)){
            E(-500,$errorMeg);
        }
        switch ((int)$data['sell_type']){
            case 100://道具
                $errorMeg = M('Admin_Validate')->validData(['item'=>$data['sell_item_id']??0]);
                break;
            case 101://卡牌
                $errorMeg = M('Admin_Validate')->validData(['card'=>$data['sell_item_id']??0]);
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
            'name' => $data['name']??(!empty($row)?$row['name']:''),
            'activity_id' => $data['activity_id']??(!empty($row)?$row['activity_id']:0),
            'type' => $data['type']??(!empty($row)?$row['type']:0),
            'sell_type' => $data['sell_type']??(!empty($row)?$row['sell_type']:0),
            'sell_item_id' => $data['sell_item_id']??(!empty($row)?$row['sell_item_id']:0),
            'sell_num' => $data['sell_num']??(!empty($row)?$row['sell_num']:0),
            'buy_type' => $data['buy_type']??(!empty($row)?$row['buy_type']:0),
            'buy_item_id' => $data['buy_item_id']??(!empty($row)?$row['buy_item_id']:0),
            'init_price' => $data['init_price']??(!empty($row)?$row['init_price']:0),
            'price' => $data['price']??(!empty($row)?$row['price']:0),
            'rebate' => $data['rebate']??(!empty($row)?$row['rebate']:0),
            'deduction' => $data['deduction']??(!empty($row)?$row['deduction']:0),
            'buy_vip' => $data['buy_vip']??(!empty($row)?$row['buy_vip']:0),
            'buy_level' => $data['buy_level']??(!empty($row)?$row['buy_level']:0),
            'buy_season_level' => $data['buy_season_level']??(!empty($row)?$row['buy_season_level']:0),
            'show_vip' => $data['show_vip']??(!empty($row)?$row['show_vip']:0),
            'limit_times' => $data['limit_times']??(!empty($row)?$row['limit_times']:0),
            'player_limit_times' => $data['player_limit_times']??(!empty($row)?$row['player_limit_times']:0),
            'one_limit_times' => $data['one_limit_times']??(!empty($row)?$row['one_limit_times']:0),
            'player_day_limit_times' => $data['player_day_limit_times']??(!empty($row)?$row['player_day_limit_times']:0),
            'player_week_limit_times' => $data['player_week_limit_times']??(!empty($row)?$row['player_week_limit_times']:0),
            'show_time' => $data['show_time']??(!empty($row)?$row['show_time']:0),
            'start_time' => $data['start_time']??(!empty($row)?$row['start_time']:0),
            'end_time' => $data['end_time']??(!empty($row)?$row['end_time']:0),
            'need_level' => $data['need_level']??(!empty($row)?$row['need_level']:0),
            'is_rare' => $data['is_rare']??(!empty($row)?$row['is_rare']:0),
            'weight' => $data['weight']??(!empty($row)?$row['weight']:0),
            'add_weight' => $data['add_weight']??(!empty($row)?$row['add_weight']:0),
            'rare_weight' => $data['rare_weight']??(!empty($row)?$row['rare_weight']:0),
            'hot_sort' => $data['hot_sort']??(!empty($row)?$row['hot_sort']:0),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
            'refresh_type' => $data['refresh_type']??(!empty($row)?$row['refresh_type']:0),
            'intro' => $data['intro']??(!empty($row)?$row['intro']:''),
            'shop_quality' => $data['shop_quality']??(!empty($row)?$row['shop_quality']:0),
            'buy_condition' => $data['buy_condition']??(!empty($row)?$row['buy_condition']:''),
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
                }
                $saveData['create_time'] = time();
                $id = $this->dao->insert($saveData);
                if($id <= 0){
                    throw new Exception("新增数据失败");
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
     * [clearCache 清除缓存]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $id [description]
     * @return   [type]           [description]
     */
    public function clearCache($id){
        Static_ResetData::shop($id);
    }
}
