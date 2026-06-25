<?php

/**
 * @Notes:球员卡牌
 * @Interface Model_Admin_CardMember
 * @author: Lvzhaoxing
 * @Time: 2023/7/6   11:28
 */
class Model_Admin_CardMember extends Dao_Static_CardMember {
    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_CardMember');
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
            'type'=> $data['type']??(!empty($row)?$row['type']:0),
            'template_member_id' => $data['template_member_id']??(!empty($row)?$row['template_member_id']:0),
            'height' => $data['height']??(!empty($row)?$row['height']:0),
            'remark'=> $data['remark']??(!empty($row)?$row['remark']:''),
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
        Static_ResetData::cardMember($id);
    }
}
