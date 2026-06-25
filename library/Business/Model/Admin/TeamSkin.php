<?php

/**
 * @Notes:球队皮肤
 * @Interface Model_Admin_TeamSkin
 * @author: Lvzhaoxing
 * @Time: 2023/8/1   16:41
 */
class Model_Admin_TeamSkin extends Dao_Static_CardMember {
    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_TeamSkin');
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
        $errorMeg = M('Admin_Validate')->validData(['team'=>$data['team_id']??0]);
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
            'name'=> $data['name']??(!empty($row)?$row['name']:''),
            'season_title'=> $data['season_title']??(!empty($row)?$row['season_title']:''),
            'image'=> $data['image']??(!empty($row)?$row['image']:''),
            'image_small'=> $data['image_small']??(!empty($row)?$row['image_small']:''),
            'team_id'=> $data['team_id']??(!empty($row)?$row['team_id']:0),
            'pos'=> $data['pos']??(!empty($row)?$row['pos']:'[]'),
            'cost_type'=> $data['cost_type']??(!empty($row)?$row['cost_type']:0),
            'cost_num' => $data['cost_num']??(!empty($row)?$row['cost_num']:0),
            'start_time' => $data['start_time']??(!empty($row)?$row['start_time']:0),
            'end_time' => $data['end_time']??(!empty($row)?$row['end_time']:0),
            'is_default' => $data['is_default']??(!empty($row)?$row['is_default']:0),
            'is_allow_buy' => $data['is_allow_buy']??(!empty($row)?$row['is_allow_buy']:0),
            'get_title' => $data['get_title']??(!empty($row)?$row['get_title']:''),
            'person_num' => $data['person_num']??(!empty($row)?$row['person_num']:0),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'state'=> $data['state']??(!empty($row)?$row['state']:0),
            'uptime' => $uptime,
        ];
        if(!empty($row)){//编辑或者同步存在数据
            $bol = $this->dao->update($saveData, "id=?", [$id]);
            if($bol === false){
                E('修改数据失败');
            }
        }else{
            if(!empty($data['id'])){//自定义ID
                $saveData['id'] = $id;
            }
            $id = $this->dao->insert($saveData);
            if(!$id){
                E("新增数据失败");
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
        Static_ResetData::teamskin($id);
    }
}
