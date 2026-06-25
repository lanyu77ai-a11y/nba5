<?php

/**
 * 巨星时刻
 */
class Model_Admin_Moment extends Dao_Static_ActivityMoment {
    private $maxId = 1000001;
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
        $errorMeg = M('Admin_Validate')->validData(['team'=>$data['right_team_id']??0,'team@1'=>$data['left_team_id']??0,'item'=>$data['item_id']??0]);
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
            'free_times' => $data['free_times']??(!empty($row)?$row['free_times']:0),
            'cost' => $data['cost']??(!empty($row)?$row['cost']:999999),
            'bingo_times' => $data['bingo_times']??(!empty($row)?$row['bingo_times']:0),
            'min_rank_score' => $data['min_rank_score']??(!empty($row)?$row['min_rank_score']:0),
            'cover' => $data['cover']??(!empty($row)?$row['cover']:''),
            'right_team_id' => $data['right_team_id']??(!empty($row)?$row['right_team_id']:0),
            'left_team_id' => $data['left_team_id']??(!empty($row)?$row['left_team_id']:0),
            'right_score' => $data['right_score']??(!empty($row)?$row['right_score']:0),
            'left_score' => $data['left_score']??(!empty($row)?$row['left_score']:0),
            'right_bonus' => $data['right_bonus']??(!empty($row)?$row['right_bonus']:0),
            'left_bonus' => $data['left_bonus']??(!empty($row)?$row['left_bonus']:0),
            'period' => $data['period']??(!empty($row)?$row['period']:0),
            'is_right' => $data['is_right']??(!empty($row)?$row['is_right']:0),
            'two_points' => $data['two_points']??(!empty($row)?$row['two_points']:0),
            'three_points' => $data['three_points']??(!empty($row)?$row['three_points']:0),
            'free_points' => $data['free_points']??(!empty($row)?$row['free_points']:0),
            'assist' => $data['assist']??(!empty($row)?$row['assist']:0),
            'score' => $data['score']??(!empty($row)?$row['score']:0),
            'item_id' => $data['item_id']??(!empty($row)?$row['item_id']:0),
            'desc' => $data['desc']??(!empty($row)?$row['desc']:''),
        ];
        $this->beginTransaction();
        try {
            if(!empty($row)){//编辑或者同步存在数据
                $bol = $this->updateById($id, $saveData);
                if($bol === false){
                    throw new Exception("修改数据失败");
                }
            }else{
                $maxId = $this->getMaxId();
                if($maxId < $this->maxId){
                    $saveData['id'] = $this->maxId;
                }
                $id = $this->insert($saveData);
                if($id <= 0){
                    throw new Exception("新增数据失败");
                }
            }
            if(isset($data['detail_data']) && !empty($data['detail_data'])){//detail数据
                $detailData = json_decode($data['detail_data'], 1);
                foreach ($detailData as $key => $value) {
                    M('Admin_MomentReward')->validData($value);
                    $value['moment_id'] = $id;
                    M('Admin_MomentReward')->saveData($value);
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
        Static_ResetData::moment($id);
    }
}
