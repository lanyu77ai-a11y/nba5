<?php
/**
 * 滚服配置
 */
class Model_Admin_Server extends Dao_Static_Cross_Server {
    private $cronTabId = 50;
    private $dao = null;
    public function __construct() {
        parent::__construct();
        $this->dao = Dao('Static_Cross_Server');
    }

    /**
     * [validData 数据校验]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/3/21   17:45
     */
    public function validData($data, &$row){
        $row = $this->dao->findById($data['id']??0);
        //这个不能判定action,这里只能 有就update 无就insert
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
            'server_group_id' => $data['server_group_id']??(!empty($row)?$row['server_group_id']:0),
            'pid'=> $data['pid']??(!empty($row)?$row['pid']:0),
            'area_name'=> $data['area_name']??(!empty($row)?$row['area_name']:''),
            'name'=> $data['name']??(!empty($row)?$row['name']:''),
            'start_time'=> $data['start_time']??(!empty($row)?$row['start_time']:0),
            'label'=> $data['label']??(!empty($row)?$row['label']:0),
            'short_name' => $data['short_name']??(!empty($row)?$row['short_name']:''),
            'sort' => $data['sort']??(!empty($row)?$row['sort']:0),
            'state' => $data['state']??(!empty($row)?$row['state']:0),
            'image' => $data['image']??(!empty($row)?$row['image']:''),
            'number' => $data['number']??(!empty($row)?$row['number']:0),
            'is_maintain' => $data['is_maintain']??(!empty($row)?$row['is_maintain']:0),
            'plan_merge_time' => $data['plan_merge_time']??(!empty($row)?$row['plan_merge_time']:0),
            'maintain_start_time' => $data['maintain_start_time']??(!empty($row)?$row['maintain_start_time']:0),
            'maintain_end_time' => $data['maintain_end_time']??(!empty($row)?$row['maintain_end_time']:0),
        ];
        $this->beginTransaction();
        try {
            $serverIds = [];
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
                array_push($serverIds, $id);
               
            }


            //修改被合服的信息
            if(!empty($data['is_merge'])){
                //先将之前的清空
                $bol = $this->dao->update(['toid'=>0], "toid=?", [$id]);
                if($bol === false){
                    throw new Exception("修改合服数据失败");
                }
                //再修改
                $mergeServerIds = explode(',', $data['merge_server_ids']);
                foreach ($mergeServerIds as $serverId){
                    $bol = $this->dao->update(['toid'=>$id], "id=?", [$serverId]);
                    if($bol === false){
                        throw new Exception("修改合服子数据失败");
                    }
                }
            }
            //获取当前大区的小区
            $smallServerList = $this->dao->query("server_group_id=?", [$saveData['server_group_id']]);
            $smallServerIds = array_column($smallServerList, 'id');
            $smallServerIds = array_merge($smallServerIds, $serverIds);
            $serverIds = json_encode($smallServerIds, JSON_NUMERIC_CHECK);

            $serverGroupId = $saveData['server_group_id'];

            if(empty($serverGroupId)){
                throw new Exception("不存在跨服数据：".$serverGroupId);
            }
            $bol = Dao('Static_Cross_ServerGroup')->updateById($serverGroupId, ['server_ids'=>$serverIds]);
            if($bol === false){
                throw new Exception("修改跨服数据失败:".$serverGroupId);
            }
            //新增/复制+非合服区
            if($data['_action'] != 'edit' && empty($data['plan_merge_time'])){
                Dao('Game_Crontab')->updateById($this->cronTabId, ['exec_time'=>0]);
            }

            $this->commit();
       
        } catch (Exception $e) {
            $this->rollBack();
            E(-500, '操作数据失败:'.$e->getMessage());
        }

        if($saveData['start_time'] > tt_time() && $saveData['pid'] == C('CENTER_CONFIG.server_id')){
            M('Center_Ladder')->centerCreateLadderSeason($id,$saveData['start_time']);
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
        Static_ResetData::server($id);
        Static_ResetData::oldServer($id);
        $serverRow = $this->dao->findById($id);
        Static_ResetData::serverList();
    }
}
