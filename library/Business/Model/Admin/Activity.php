<?php

/**
 * 活动
 */
class Model_Admin_Activity extends Dao_Static_Activity {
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
            case 'sync'://存在则修改，不存在则新增
                break;
        }
        $args = json_decode($data['arg']??'{}', 1);
        if(empty($args)){
            return true;
        }
        $errorMeg = '';
        switch ($data['type']){
            case 2://礼包活动
                $errorMeg = M('Admin_Validate')->validData(['item'=>$args['guess_info']['reward_item_id']??0]);
                break;
            case 16://每日特惠
                foreach ($args as $po=>$rows){
                    $i = 1;
                    foreach ($rows as $day=>$rewardId){
                        $errorMeg = M('Admin_Validate')->validData(['reward'=>$rewardId??0]);
                        if(!empty($errorMeg)){
                            break;
                        }
                        $i++;
                    }
                    if(!empty($errorMeg)){
                        break;
                    }
                }
                break;
            case 17://球探精英活动
                $errorMeg = M('Admin_Validate')->validData(['reward'=>$args['reward_detail_id']??0]);
                break;
            case 20://九宫格
                $m = 1;
                foreach($args['score_list'] as $num => $rewardDetailId){
                    $errorMeg = M('Admin_Validate')->validData(['reward'=>$rewardDetailId??0]);
                    if(!empty($errorMeg)){
                        break;
                    }
                    $m++;
                }
                break;
            case 21://活动关卡
                $errorMeg = M('Admin_Validate')->validData(['reward'=>$args['advance_reward_detail_id']??0]);
                break;
            case 30://基金//{"1":{"cost_num":680,"reward_detail_id":22101,"title":"成长基金"},"2":{"cost_num":1280,"reward_detail_id":22118,"title":"高级成长基金"},"3":{"cost_num":6480,"reward_detail_id":22143,"title":"VIP成长基金"}}
                foreach ($args as $idx => $value){
                    foreach ($value as $field => $val){
                        $data['arg_'.$idx.'_'.$field] = $val;
                        if($field == 'reward_detail_id'){
                            $errorMeg = M('Admin_Validate')->validData(['reward'=>$val??0]);
                            if(!empty($errorMeg)){
                                break;
                            }
                        }
                    }
                    if(!empty($errorMeg)){
                        break;
                    }
                }
                break;
            case 38://月签到
                if(isset($args['unlock_price'])){//收费
                    $errorMeg = M('Admin_Validate')->validData(['reward'=>$args['unlock_reward']??0]);
                }
                break;
            case 41://球队激励活动//{"1":{"limit_level":0,"unlock_price":3280,"unlock_reward":500},"2":{"limit_level":5,"unlock_price":6480,"unlock_reward":500}}
                foreach ($args as $idx=> $arg){
                    $errorMeg = M('Admin_Validate')->validData(['reward'=>$arg['unlock_reward']??0]);
                    if(!empty($errorMeg)){
                        break;
                    }
                }
                break;
            case 43://boss活动//{"template":1,"buy_ticket_limit":5000,"team_buff_id":3}
                $bossRow = Dao('Static_BossRestrainTeamBuff')->findById($args['team_buff_id']);
                if(empty($bossRow)){
                    $errorMeg = 'Boss克制球队加成不存在'.$args['team_buff_id'];
                }
                break;
            case 55://球队保卫战活动//{"start_pos_item":271,"start_pos_cost_num":1,"bench_pos_item":272,"bench_pos_cost_num":2,
                $errorMeg = M('Admin_Validate')->validData(['item'=>$args['start_pos_item']??0, 'item@1'=>$args['bench_pos_item']??0, 'reward'=>$args['hook_start_reward']??0, 'reward@1'=>$args['hook_bench_reward']??0]);
                break;
            case 89://球员集结活动{"add_score":1,"gift_activity_id":68,"gift_type":3,"recycle_item_id":755,"recycle_message":41,"free_reward_type":52,"free_reward_num":1,"free_reward_item_id":0}
                $errorMeg = M('Admin_Validate')->validData(['activity'=>$args['gift_activity_id']??0, 'item'=>$args['recycle_item_id']??0, 'message'=>$args['recycle_message']??0, 'item@1'=>$args['free_reward_item_id']??0]);
                break;
            case 93://开服活动-训练营{"sub_type":2,"gift_activity_id":19,"gift_type":1}
                $errorMeg = M('Admin_Validate')->validData(['activity'=>$args['gift_activity_id']??0]);
                break;
            case 99://季度卡集成活动{"buy_passport":{"1":{"price":980,"show_reward_detail_id":1001972},"2":{"price":3280,"show_reward_detail_id":10}},"need_exp":100,"buy_level":{"1":1,"5":1},"title":"活动通行证进阶","buy_level_cost_num":100,"buy_level_cost_type":2,"icon":"24_xiaji_tongxingzheng.png","image":"24_xiaji_txz_level.png"}
                $errorMeg = M('Admin_Validate')->validData(['reward'=>$args['buy_passport'][1]['show_reward_detail_id']??0, 'reward@1'=>$args['buy_passport'][2]['show_reward_detail_id']??0]);
                break;
            case 108://3v3 {"win_base_score":100,"team_id":30,"add_ability":400,"npc_ability":400,"cost_type":2,"cost_item_id":0,"cost_num":10,"ratio":10,"big_three_item_id":1000557,"npc_min_score":35,"npc_max_score":48,"score":1,"assists":1.2,"steals":1.2,"rebounds":1.2,"blocks":1.2,"fault":1.2,"reward_detail_id":10,"cards":[2000092,2000093,2000094]}
                $errorMeg = M('Admin_Validate')->validData(['item'=>$args['cost_item_id']??0, 'reward'=>$args['reward_detail_id']??0]);
                break;
            case 113://欧气抽 {"reward_detail_id":742200,"cost_type":66,"cost_num":{"1":2,"10":20},"cost_rate":10,"same_teams":{"2":20,"3":40,"4":60,"5":80,"6":100,"7":120,"8":140,"9":160,"10":180},"lose_teams":{"4":30},"same_cards":{"2":40,"3":80,"4":120,"5":160,"6":200,"7":240,"8":280,"9":320,"10":360}}
                $errorMeg = M('Admin_Validate')->validData(['reward'=>$args['reward_detail_id']??0]);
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
            'group' => $data['group']??(!empty($row)?$row['group']:0),
            'pid' => $data['pid']??(!empty($row)?$row['pid']:0),
            'type' => $data['type']??(!empty($row)?$row['type']:0),
            'title_id' => $data['title_id']??(!empty($row)?$row['title_id']:''),
            'title' => $data['title']??(!empty($row)?$row['title']:''),
            'image' => $data['image']??(!empty($row)?$row['image']:''),
            'image_bg' => $data['image_bg']??(!empty($row)?$row['image_bg']:''),
            'icon' => $data['icon']??(!empty($row)?$row['icon']:''),
            'link_url' => $data['link_url']??(!empty($row)?$row['link_url']:''),
            'link_title' => $data['link_title']??(!empty($row)?$row['link_title']:''),
            'link_id' => $data['link_id']??(!empty($row)?$row['link_id']:0),
            'is_hide' => $data['is_hide']??(!empty($row)?$row['is_hide']:0),
            'show_time' => $data['show_time']??(!empty($row)?$row['show_time']:0),
            'start_time' => $data['start_time']??(!empty($row)?$row['start_time']:0),
            'end_time' => $data['end_time']??(!empty($row)?$row['end_time']:0),
            'reward_start_time' => $data['reward_start_time']??(!empty($row)?$row['reward_start_time']:0),
            'reward_end_time' => $data['reward_end_time']??(!empty($row)?$row['reward_end_time']:0),
            'content' => $data['content']??(!empty($row)?$row['content']:''),
            'channel_condition' => $data['channel_condition']??(!empty($row)?$row['channel_condition']:''),
            'server_type' => $data['server_type']??(!empty($row)?$row['server_type']:0),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
            'arg' => $data['arg']??(!empty($row)?$row['arg']:''),
            'server_group_ids' => $data['server_group_ids']??(!empty($row)?$row['server_group_ids']:''),
            //'is_new_template' => $data['is_new_template']??(!empty($row)?$row['is_new_template']:0),//不允许更改
            'is_new_open' => $data['is_new_open']??(!empty($row)?$row['is_new_open']:0),
        ];
        $this->beginTransaction();
        try {
            if(!empty($row)){//编辑或者同步存在数据
                $saveData['update_time'] = time();
                $bol = $this->updateById($id, $saveData);
                if($bol === false){
                    throw new Exception("修改数据失败");
                }
            }else{
                if(!empty($data['id'])){//自定义ID
                    $saveData['id'] = $id;
                }
                $saveData['create_time'] = time();
                $id = $this->insert($saveData);
                if($id <= 0){
                    throw new Exception("新增活动失败");
                }
            }
            if(isset($data['detail_data']) && !empty($data['detail_data'])){//detail数据
                $detailData = json_decode($data['detail_data'], true);
                foreach ($detailData as $key => $value) {
                    M('Admin_ActivityDetail')->validData($value);
                    $value['activity_id'] = $id;
                    M('Admin_ActivityDetail')->saveData($value);
                }
            }
            //区服限定
            $serverRelationList = json_decode($data['server_relation'], true);
            foreach ($serverRelationList as &$info){
                $info['relation_id'] = $id;
            }
            if(empty($serverRelationList)){//全取消或未设定
                $serverRelationList = [['relation_id'=>$id]];
            }

            /** @Var Model_Admin_ServerRelation $serverRelationModel*/
            $serverRelationModel = M('Admin_ServerRelation');
            $serverRelationModel->saveData($serverRelationList, Constant_Param::SERVER_RELATION_ACTIVITY, $data['server_type']);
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
        Static_ResetData::activity($id);
    }
}
