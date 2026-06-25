<?php
/**
 * 赛季npc模板
 */
class Model_Admin_SeasonNpc extends Dao_Static_SeasonNpc {
    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data){
        $errorMeg = M('Admin_Validate')->validData([
            'npc'=>$data['npc_id']??0,
            'team'=>$data['team_id']??0,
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
            'team_id'=> $data['team_id']??(!empty($row)?$row['team_id']:0),
            'title_id'=> $data['title_id']??(!empty($row)?$row['title_id']:''),
            'npc_float_attr_num'=> $data['npc_float_attr_num']??(!empty($row)?$row['npc_float_attr_num']:0),
            'npc_id'=> $data['npc_id']??(!empty($row)?$row['npc_id']:0),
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
        Static_ResetData::seasonNpc($id);
    }
}
