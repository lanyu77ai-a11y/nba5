<?php

/**
 * @Notes:教练卡牌
 * @Interface Model_Admin_CoachCard
 * @author: Lvzhaoxing
 * @Time: 2024/7/11   13:35
 */
class Model_Admin_CoachCard extends Dao_Static_CoachCard {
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
        $errorMeg = M('Admin_Validate')->validData(['card_member'=>$data['card_member_id']??0,'team'=>$data['team_id']??0]);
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
        $uptime = tt_time();
        $saveData = [
            'id'=> empty($id)?$data['id']: $id,
            'card_type'=> $data['card_type']??(!empty($row)?$row['card_type']:0),
            'season' => $data['season']??(!empty($row)?$row['season']:0),
            'name' => $data['name']??(!empty($row)?$row['name']:''),
            'card_member_id' => $data['card_member_id']??(!empty($row)?$row['card_member_id']:0),
            'team_id' => $data['team_id']??(!empty($row)?$row['team_id']:0),
            'image' => $data['image']??(!empty($row)?$row['image']:''),
            'quality' => $data['quality']??(!empty($row)?$row['quality']:0),
            'show_quality' => $data['show_quality']??(!empty($row)?$row['show_quality']:0),
            'three_points' => $data['three_points']??(!empty($row)?$row['three_points']:0),
            'two_points' => $data['two_points']??(!empty($row)?$row['two_points']:0),
            'assists' => $data['assists']??(!empty($row)?$row['assists']:0),
            'rebounds' => $data['rebounds']??(!empty($row)?$row['rebounds']:0),
            'steals' => $data['steals']??(!empty($row)?$row['steals']:0),
            'blocks' => $data['blocks']??(!empty($row)?$row['blocks']:0),
            'two_points_accuracy' => $data['two_points_accuracy']??(!empty($row)?$row['two_points_accuracy']:0),
            'three_points_accuracy' => $data['three_points_accuracy']??(!empty($row)?$row['three_points_accuracy']:0),
            'cp_defense' => $data['cp_defense']??(!empty($row)?$row['cp_defense']:0),
            'pass' => $data['pass']??(!empty($row)?$row['pass']:0),
            'ability' => $data['ability']??(!empty($row)?$row['ability']:0),
            'attack_type' => $data['attack_type']??(!empty($row)?$row['attack_type']:0),
            'sub_attack_type' => $data['sub_attack_type']??(!empty($row)?$row['sub_attack_type']:0),
            'offense_tactics_ids' => $data['offense_tactics_ids']??(!empty($row)?$row['offense_tactics_ids']:'[]'),
            'defense_tactics_ids' => $data['defense_tactics_ids']??(!empty($row)?$row['defense_tactics_ids']:'[]'),
            //'state' => 1,
            'state' => $data['state']??(!empty($row)?$row['state']:0),
            'is_piece_card' => $data['is_piece_card']??(!empty($row)?$row['is_piece_card']:0),
            'uptime' => $uptime,
        ];
        $this->beginTransaction();
        try {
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
            //卡册
            if(!empty($data['detail_book_data'])){
                $cardBookDetailData = json_decode($data['detail_book_data'], true);
                if(!empty($cardBookDetailData)){
                    $cardBookDetailData['card_id'] = $id;
                    $row = [];
                    M('Admin_CoachCardBookMember')->validData($cardBookDetailData, $row);
                    M('Admin_CoachCardBookMember')->saveData($cardBookDetailData, $row);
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
        Static_ResetData::coachcard($id);
    }
}
