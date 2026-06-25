<?php

/**
 * @Notes:卡牌
 * @Interface Model_Admin_CardMember
 * @author: Lvzhaoxing
 * @Time: 2023/7/6   11:28
 */
class Model_Admin_Card extends Dao_Static_Card {
    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_Card');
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
            'type'=> $data['type']??(!empty($row)?$row['type']:1),
            'season' => $data['season']??(!empty($row)?$row['season']:0),
            'name' => $data['name']??(!empty($row)?$row['name']:''),
            'card_member_id' => $data['card_member_id']??(!empty($row)?$row['card_member_id']:0),
            'team_id' => $data['team_id']??(!empty($row)?$row['team_id']:0),
            'position' => $data['position']??(!empty($row)?$row['position']:0),
            'pos_options' => $data['pos_options']??(!empty($row)?$row['pos_options']:0),
            'image' => $data['image']??(!empty($row)?$row['image']:''),
            'is_robot' => $data['is_robot']??(!empty($row)?$row['is_robot']:0),
            'is_player' => $data['is_player']??(!empty($row)?$row['is_player']:0),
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
            'free_throw_accuracy' => $data['free_throw_accuracy']??(!empty($row)?$row['free_throw_accuracy']:0),
            'cp_defense' => $data['cp_defense']??(!empty($row)?$row['cp_defense']:0),
            'pass' => $data['pass']??(!empty($row)?$row['pass']:0),
            'aggress' => $data['aggress']??(!empty($row)?$row['aggress']:0),
            'power' => $data['power']??(!empty($row)?$row['power']:0),
            'giant_moment' => $data['giant_moment']??(!empty($row)?$row['giant_moment']:0),
            'ability' => $data['ability']??(!empty($row)?$row['ability']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
            //'state' => 1,
            'number' => $data['number']??(!empty($row)?$row['number']:0),
            'is_piece_card' => $data['is_piece_card']??(!empty($row)?$row['is_piece_card']:1),
            'origin' => $data['origin']??(!empty($row)?$row['origin']:''),
            'remark' => $data['remark']??(!empty($row)?$row['remark']:''),
            //'is_ballot' => $data['is_ballot']??(!empty($row)?$row['is_ballot']:0),//不能新增=1
            'uptime' => $uptime,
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
                $id = $this->dao->insert($saveData);
                if(!$id){
                    throw new Exception("新增数据失败");
                }
            }
            //蓝卡
            if($data['quality'] == 601){
                $detailData = json_decode($data['detail_data'], true);
                if(!empty($detailData)){
                    $detailData['id'] = $id;
                    $row = [];
                    M('Admin_CardShine')->validData($detailData, $row);
                    M('Admin_CardShine')->saveData($detailData, $row);
                }
            }else if($data['quality'] == 100){
                $detailData = json_decode($data['detail_data'], true);
                if(!empty($detailData)){
                    $detailData['id'] = $id;
                    $row = [];
                    M('Admin_CardIron')->validData($detailData, $row);
                    M('Admin_CardIron')->saveData($detailData, $row);
                }
            }
            //卡册
            if(!empty($data['detail_book_data'])){
                $cardBookDetailData = json_decode($data['detail_book_data'], true);
                if(!empty($cardBookDetailData)){
                    $cardBookDetailData['card_id'] = $id;
                    $row = [];
                    M('Admin_CardBookMember')->validData($cardBookDetailData, $row);
                    M('Admin_CardBookMember')->saveData($cardBookDetailData, $row);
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
        Static_ResetData::card($id);
    }
}
