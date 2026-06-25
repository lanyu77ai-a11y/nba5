<?php

/**
 * @Notes:登录公告
 * @Interface Model_Admin_NoticeLogin
 * @author: Lvzhaoxing
 * @Time: 2023/7/4   11:59
 */
class Model_Admin_NoticeLogin extends Dao_Static_Message {
    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_NoticeLogin');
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
    }
    /**
     * [saveData 保存消息数据]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     * @return   [type]             [description]
     */
    public function saveData($data, $row){
        $id = $data['id']??0;
        $saveData = [
            'id' => $id,
            'is_default'=> $data['is_default']??(!empty($row)?$row['is_default']:0),
            'type'=> $data['type']??(!empty($row)?$row['type']:0),
            'show_start_time'=> $data['show_start_time']??(!empty($row)?$row['show_start_time']:0),
            'show_end_time' => $data['show_end_time']??(!empty($row)?$row['show_end_time']:0),
            'activity_id' => $data['activity_id']??(!empty($row)?$row['activity_id']:0),
            'title' => $data['title']??(!empty($row)?$row['title']:''),
            'content_title' => $data['content_title']??(!empty($row)?$row['content_title']:''),
            'content' => $data['content']??(!empty($row)?$row['content']:''),
            'footnote' => $data['footnote']??(!empty($row)?$row['footnote']:''),
            'image' => $data['image']??(!empty($row)?$row['image']:''),
            'link' => $data['link']??(!empty($row)?$row['link']:''),
            'server_type' => $data['server_type']??(!empty($row)?$row['server_type']:0),
            'channel_condition' => $data['channel_condition']??(!empty($row)?$row['channel_condition']:''),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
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
                if(!$id){
                    throw new Exception("新增数据失败");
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
            $serverRelationModel->saveData($serverRelationList, Constant_Param::SERVER_RELATION_LOGIN_NOTICE_TYPE, $data['server_type']);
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
        Static_ResetData::noticeLogin($id);
    }
}
