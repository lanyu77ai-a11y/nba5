<?php
/**
 * 赛季奖励模板
 */
class Model_Admin_SeasonReward extends Dao_Static_SeasonReward {
    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data){
        $errorMeg = M('Admin_Validate')->validData([
            'reward'=>$data['reward_detail_id']??0,
            ]);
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
    public function saveData($data){
        $id = $data['id']??0;
        $row = $this->findById($id);
        $saveData = [
            'season_type'=> $data['season_type']??(!empty($row)?$row['season_type']:0),
            'season_level'=> $data['season_level']??(!empty($row)?$row['season_level']:0),
            'reward_type'=> $data['reward_type']??(!empty($row)?$row['reward_type']:0),
            'num'=> $data['num']??(!empty($row)?$row['num']:0),
            'title'=> $data['title']??(!empty($row)?$row['title']:''),
            'title_id'=> $data['title_id']??(!empty($row)?$row['title_id']:''),
            'reward_detail_id'=> $data['reward_detail_id']??(!empty($row)?$row['reward_detail_id']:0),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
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
        Static_ResetData::seasonReward($id);
    }
}
