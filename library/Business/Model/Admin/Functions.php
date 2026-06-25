<?php

/**
 * @Notes:功能开关
 * @Interface Model_Admin_Item
 * @author: Lvzhaoxing
 * @Time: 2023/4/17   18:06
 */
class Model_Admin_Functions extends Dao_Static_Functions {

    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_Functions');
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
            case 'edit'://仅修改
                if(empty($row)){
                    E(-500,'数据不存在');
                }
                break;
        }

    }

    /**
     * [saveData 保存消息数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @param    [type]       $row  [空则是推送新增]
     * @return   [type]             [description]
     */
    public function saveData($data, $row){
        $id = $data['id']??0;
        $saveData = [
            'id' => $id,
            'name'=> $data['name']??(!empty($row)?$row['name']:''),
            'identify'=> $data['identify']??(!empty($row)?$row['identify']:''),
            'icon'=> $data['icon']??(!empty($row)?$row['icon']:''),
            'link'=> $data['link']??(!empty($row)?$row['link']:''),
            'type'=> $data['type']??(!empty($row)?$row['type']:0),
            'type_param'=> $data['type_param']??(!empty($row)?$row['type_param']:0),
            'extra'=> $data['extra']??(!empty($row)?$row['extra']:''),
            'intro'=> $data['intro']??(!empty($row)?$row['intro']:''),
            'err_msg'=> $data['intro']??(!empty($row)?$row['err_msg']:''),
            'is_quietly'=> $data['is_quietly']??(!empty($row)?$row['is_quietly']:0),
            'state'=> $data['state']??(!empty($row)?$row['state']:0),
            'uptime' => tt_time(),
        ];
        if(!empty($row)){//编辑或者同步存在数据
            $bol = $this->dao->update($saveData, "id=?", [$id]);
            if($bol === false){
                E(-500, '修改数据失败');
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
        Static_ResetData::functions($id);
    }
}
