<?php
return array (
  'boss' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'type' => 'type',
      'boss_id' => 'boss_id',
      'day' => 'day',
      'hour' => 'hour',
      'level' => 'level',
      'state' => 'state',
      'score' => 'score',
      'killer_player_id' => 'killer_player_id',
      'kill_time' => 'kill_time',
      'rank_list' => 'rank_list',
      'kill_player_num' => 'kill_player_num',
      'total_kill_times' => 'total_kill_times',
      'end_time' => 'end_time',
      'last_push_time' => 'last_push_time',
      'double_exp' => 'double_exp',
      'restrain_team' => 'restrain_team',
      'finish_time' => 'finish_time',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'chat' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'type' => 'type',
      'type_id' => 'type_id',
      'message' => 'message',
      'speak_player_info' => 'speak_player_info',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'period' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'season_fight_time' => 'season_fight_time',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'player' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'user_id' => 'user_id',
      'user_code' => 'user_code',
      'channel' => 'channel',
      'third_uid' => 'third_uid',
      'player_name' => 'player_name',
      'image' => 'image',
      'team_id' => 'team_id',
      'team_icon_id' => 'team_icon_id',
      'level' => 'level',
      'mobile' => 'mobile',
      'vip' => 'vip',
      'vip_exp' => 'vip_exp',
      'state' => 'state',
      'create_time' => 'create_time',
      'login_time' => 'login_time',
      'expire_time' => 'expire_time',
      'online_time' => 'online_time',
      'from' => 'from',
      'sub_from' => 'sub_from',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'player_achievement_level' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'type' => 'type',
      'level' => 'level',
      'achievement_num' => 'achievement_num',
      'last_reward_level' => 'last_reward_level',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'type',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'type = ?',
    ),
  ),
  'player_achievement_level_reward' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'type' => 'type',
      'level' => 'level',
      'gain_reward_time' => 'gain_reward_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'type',
      2 => 'level',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'type = ?',
      2 => 'level = ?',
    ),
  ),
  'player_achievement_reward' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'achievement_task_id' => 'achievement_task_id',
      'gain_reward_time' => 'gain_reward_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'achievement_task_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'achievement_task_id = ?',
    ),
  ),
  'player_achievement_subtype' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'subtype' => 'subtype',
      'condition1' => 'condition1',
      'condition2' => 'condition2',
      'max_num' => 'max_num',
      'curr_num' => 'curr_num',
      'appoint_id' => 'appoint_id',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'subtype',
      2 => 'condition1',
      3 => 'condition2',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'subtype = ?',
      2 => 'condition1 = ?',
      3 => 'condition2 = ?',
    ),
  ),
  'player_active_info' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'batch_no' => 'batch_no',
      'player_id' => 'player_id',
      'level_id' => 'level_id',
      'all_exp' => 'all_exp',
      'exp' => 'exp',
      'level_up_exp' => 'level_up_exp',
      'extra_exp' => 'extra_exp',
      'extra_reward_num' => 'extra_reward_num',
      'buy_time' => 'buy_time',
      'advance_extra_reward_num' => 'advance_extra_reward_num',
    ),
    'primaries' => 
    array (
      0 => 'batch_no',
      1 => 'player_id',
    ),
    'conditions' => 
    array (
      0 => 'batch_no = ?',
      1 => 'player_id = ?',
    ),
  ),
  'player_activity' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'activity_detail_id' => 'activity_detail_id',
      'batch_no' => 'batch_no',
      'state' => 'state',
      'reward_time' => 'reward_time',
      'reward_times' => 'reward_times',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'activity_detail_id',
      2 => 'batch_no',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'activity_detail_id = ?',
      2 => 'batch_no = ?',
    ),
  ),
  'player_activity_assess' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'score1' => 'score1',
      'score2' => 'score2',
      'score3' => 'score3',
      'score4' => 'score4',
      'level' => 'level',
      'report_time' => 'report_time',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'player_activity_type' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'batch_no' => 'batch_no',
      'type' => 'type',
      'refer' => 'refer',
      'is_contain' => 'is_contain',
      'value' => 'value',
      'update_time' => 'update_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'batch_no',
      2 => 'type',
      3 => 'refer',
      4 => 'is_contain',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'batch_no = ?',
      2 => 'type = ?',
      3 => 'refer = ?',
      4 => 'is_contain = ?',
    ),
  ),
  'player_bag' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'item_id' => 'item_id',
      'num' => 'num',
      'create_time' => 'create_time',
      'update_time' => 'update_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'item_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'item_id = ?',
    ),
  ),
  'player_boss_personal' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'energy' => 'energy',
      'energy_time' => 'energy_time',
      'curr_id' => 'curr_id',
      'last_select_id' => 'last_select_id',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'player_boss_personal_detail' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'boss_id' => 'boss_id',
      'num' => 'num',
      'score' => 'score',
      'guide_star' => 'guide_star',
      'kill_times' => 'kill_times',
      'first_kill_time' => 'first_kill_time',
      'last_day' => 'last_day',
      'multiple' => 'multiple',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'boss_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'boss_id = ?',
    ),
  ),
  'player_card_book' =>
  array (
    'fields' =>
    array (
      'id' => 'id',
      'level' => 'level',
      'point' => 'point',
      'total_num' => 'total_num',
      'diamond_total' => 'diamond_total',
      'diamond_gained' => 'diamond_gained',
      'score' => 'score',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'player_card_book_detail' =>
  array (
    'fields' =>
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'card_book_id' => 'card_book_id',
      'num' => 'num',
      'chest_count' => 'chest_count',
      'chest_last_gain_time' => 'chest_last_gain_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'card_book_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'card_book_id = ?',
    ),
  ),
  'player_card_book_level' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'level' => 'level',
      'gain_reward_time' => 'gain_reward_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'level',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'level = ?',
    ),
  ),
  'player_card_book_member' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'card_book_id' => 'card_book_id',
      'card_id' => 'card_id',
      'gain_reward_time' => 'gain_reward_time',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'card_book_id',
      2 => 'card_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'card_book_id = ?',
      2 => 'card_id = ?',
    ),
  ),
  'player_card_book_task' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'task_id' => 'task_id',
      'gain_reward_time' => 'gain_reward_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'task_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'task_id = ?',
    ),
  ),
  'player_card_book_buff' =>
  array (
    'fields' =>
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'bufftype' => 'bufftype',
      'buffid' => 'buffid',
      'value' => 'value',
    ),
    'primaries' =>
    array (
      0 => 'player_id',
      1 => 'bufftype',
      2 => 'buffid',
    ),
    'conditions' =>
    array (
      0 => 'player_id = ?',
      1 => 'bufftype = ?',
      2 => 'buffid = ?',
    ),
  ),
  'player_card_group' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'card_id' => 'card_id',
      'num' => 'num',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'card_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'card_id = ?',
    ),
  ),
  'player_card_member_piece' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'card_member_id' => 'card_member_id',
      'num' => 'num',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'card_member_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'card_member_id = ?',
    ),
  ),
  'player_card_shop' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'card_shop_id' => 'card_shop_id',
      'total_num' => 'total_num',
      'free_buy_num' => 'free_buy_num',
      'free_day_use_date' => 'free_day_use_date',
      'free_day_use_num' => 'free_day_use_num',
      'half_buy_num' => 'half_buy_num',
      'half_day_use_date' => 'half_day_use_date',
      'half_day_use_num' => 'half_day_use_num',
      'bingo_num' => 'bingo_num',
      'debingo_num' => 'debingo_num',
      'normal_bingo_num' => 'normal_bingo_num',
      'free_count' => 'free_count',
      'user_max_num' => 'user_max_num',
      'end_time' => 'end_time',
      'limit_draw_date' => 'limit_draw_date',
      'limit_draw_num' => 'limit_draw_num',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'card_shop_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'card_shop_id = ?',
    ),
  ),
  'player_cards' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'card_id' => 'card_id',
      'star' => 'star',
      'level' => 'level',
      'level_exp' => 'level_exp',
      'is_lock' => 'is_lock',
      'two_points' => 'two_points',
      'three_points' => 'three_points',
      'assists' => 'assists',
      'rebounds' => 'rebounds',
      'steals' => 'steals',
      'blocks' => 'blocks',
      'two_points_accuracy' => 'two_points_accuracy',
      'three_points_accuracy' => 'three_points_accuracy',
      'cp_defense' => 'cp_defense',
      'pass' => 'pass',
      'aggress' => 'aggress',
      'state' => 'state',
      'ability' => 'ability',
      'swallow_id' => 'swallow_id',
      'swallow_time' => 'swallow_time',
      'swallow_type' => 'swallow_type',
      'sell_time' => 'sell_time',
      'duty_master_id' => 'duty_master_id',
      'duty_spur_id' => 'duty_spur_id',
      'skin_id' => 'skin_id',
      'update_time' => 'update_time',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'player_cards_extra' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'points' => 'points',
      'points_dist' => 'points_dist',
      'inherit_id' => 'inherit_id',
      'factor_list' => 'factor_list',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'player_drop' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'drop_id' => 'drop_id',
      'bingo' => 'bingo',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'drop_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'drop_id = ?',
    ),
  ),
  'player_extra' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'recycle_guess_card_type' => 'recycle_guess_card_type',
      'change_name_times' => 'change_name_times',
      'bg_music' => 'bg_music',
      'draw_animation' => 'draw_animation',
      'game_music' => 'game_music',
      'add_card_limit' => 'add_card_limit',
      'boss_challenge_time' => 'boss_challenge_time',
      'boss_challenge_left' => 'boss_challenge_left',
      'auto_kill_boss' => 'auto_kill_boss',
      'friend_fight_time' => 'friend_fight_time',
      'friend_fight_times' => 'friend_fight_times',
      'first_pay_buy_time' => 'first_pay_buy_time',
      'first_pay_reward_time' => 'first_pay_reward_time',
      'pve_match_shop_lucky' => 'pve_match_shop_lucky',
      'last_speak_time' => 'last_speak_time',
      'banned_start_time' => 'banned_start_time',
      'banned_end_time' => 'banned_end_time',
      'same_speak_times' => 'same_speak_times',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'player_friend' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'other_id' => 'other_id',
      'state' => 'state',
      'create_time' => 'create_time',
      'taunt_id' => 'taunt_id',
      'view_time' => 'view_time',
      'is_best' => 'is_best',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'other_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'other_id = ?',
    ),
  ),
  'player_friend_fight' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'other_id' => 'other_id',
      'fight_time' => 'fight_time',
      'defier' => 'defier',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'other_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'other_id = ?',
    ),
  ),
  'player_friend_fight_num' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'batch_no' => 'batch_no',
      'num' => 'num',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'batch_no',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'batch_no = ?',
    ),
  ),
  'player_friend_info' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'exp' => 'exp',
      'level_id' => 'level_id',
      'level_up_exp' => 'level_up_exp',
      'fight_num' => 'fight_num',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
    ),
  ),
  'player_friend_match' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'batch_no' => 'batch_no',
      'player_id' => 'player_id',
      'match_id' => 'match_id',
      'score' => 'score',
      'is_win' => 'is_win',
      'create_time' => 'create_time',
      'report_id' => 'report_id',
    ),
    'primaries' => 
    array (
      0 => 'batch_no',
      1 => 'player_id',
      2 => 'match_id',
    ),
    'conditions' => 
    array (
      0 => 'batch_no = ?',
      1 => 'player_id = ?',
      2 => 'match_id = ?',
    ),
  ),
  'player_friend_reward' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'points_id' => 'points_id',
      'reward_time' => 'reward_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'points_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'points_id = ?',
    ),
  ),
  'player_fund_reward_list' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'activity_id' => 'activity_id',
      'type' => 'type',
      'condition_type_1' => 'condition_type_1',
      'condition_type_2' => 'condition_type_2',
      'condition_type_3' => 'condition_type_3',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'activity_id',
      2 => 'type',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'activity_id = ?',
      2 => 'type = ?',
    ),
  ),
  'player_guide' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'guide_id' => 'guide_id',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'guide_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'guide_id = ?',
    ),
  ),
  'player_honor' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'type' => 'type',
      'num' => 'num',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'type',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'type = ?',
    ),
  ),
  'player_honor_card_member' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'type' => 'type',
      'card_member_id' => 'card_member_id',
      'num' => 'num',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'type',
      2 => 'card_member_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'type = ?',
      2 => 'card_member_id = ?',
    ),
  ),
  'player_honor_cards' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_cards_id' => 'player_cards_id',
      'type' => 'type',
      'player_id' => 'player_id',
      'num' => 'num',
    ),
    'primaries' => 
    array (
      0 => 'player_cards_id',
      1 => 'type',
    ),
    'conditions' => 
    array (
      0 => 'player_cards_id = ?',
      1 => 'type = ?',
    ),
  ),
  'player_honor_detail' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'type' => 'type',
      'player_cards_id' => 'player_cards_id',
      'cards_extra' => 'cards_extra',
      'card_id' => 'card_id',
      'season_level' => 'season_level',
      'season' => 'season',
      'ability' => 'ability',
      'win' => 'win',
      'lose' => 'lose',
      'create_time' => 'create_time',
      'state' => 'state',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'player_honor_subtype' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'type' => 'type',
      'subtype' => 'subtype',
      'num' => 'num',
      'extra' => 'extra',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'type',
      2 => 'subtype',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'type = ?',
      2 => 'subtype = ?',
    ),
  ),
  'player_kill_boss' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'boss_id' => 'boss_id',
      'day' => 'day',
      'hour' => 'hour',
      'state' => 'state',
      'score' => 'score',
      'check_time' => 'check_time',
      'kill_times' => 'kill_times',
      'last_kill_time' => 'last_kill_time',
      'rank' => 'rank',
      'is_kill_boss' => 'is_kill_boss',
      'cooling_times' => 'cooling_times',
      'join_reward' => 'join_reward',
      'rank_reward' => 'rank_reward',
      'kill_boss_reward' => 'kill_boss_reward',
      'reward_time' => 'reward_time',
      'is_auto' => 'is_auto',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'boss_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'boss_id = ?',
    ),
  ),
  'player_lineup' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'type' => 'type',
      'is_spare' => 'is_spare',
      'ability' => 'ability',
      'max_ability' => 'max_ability',
      'offense_tactic' => 'offense_tactic',
      'defense_tactic' => 'defense_tactic',
      'tactic_style' => 'tactic_style',
      'yokes' => 'yokes',
      'giant_moment_card_id' => 'giant_moment_card_id',
      'lineup_no' => 'lineup_no',
      'team_list' => 'team_list',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'player_lineup_cards' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'lineup_id' => 'lineup_id',
      'pos' => 'pos',
      'player_id' => 'player_id',
      'cards_id' => 'cards_id',
      'match_time' => 'match_time',
      'yoke_level_id' => 'yoke_level_id',
      'add_power' => 'add_power',
      'add_free_throw_accuracy' => 'add_free_throw_accuracy',
    ),
    'primaries' => 
    array (
      0 => 'lineup_id',
      1 => 'pos',
    ),
    'conditions' => 
    array (
      0 => 'lineup_id = ?',
      1 => 'pos = ?',
    ),
  ),
  'player_lineup_type' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'type' => 'type',
      'subtype' => 'subtype',
      'lineup_id' => 'lineup_id',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'type',
      2 => 'subtype',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'type = ?',
      2 => 'subtype = ?',
    ),
  ),
  'player_message' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'message_id' => 'message_id',
      'has_attach' => 'has_attach',
      'reward_time' => 'reward_time',
      'is_read' => 'is_read',
      'reward_detail_id' => 'reward_detail_id',
      'multiple' => 'multiple',
      'content_val' => 'content_val',
      'delete_time' => 'delete_time',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'player_month_card' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'month_card_id' => 'month_card_id',
      'end_time' => 'end_time',
      'reward_time' => 'reward_time',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'month_card_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'month_card_id = ?',
    ),
  ),
  'player_month_sign' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'activity_id' => 'activity_id',
      'login_num' => 'login_num',
      'replenish_num' => 'replenish_num',
      'received_num' => 'received_num',
      'all_received_num' => 'all_received_num',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'activity_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'activity_id = ?',
    ),
  ),
  'player_month_sign_day' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'activity_id' => 'activity_id',
      'month_sign_id' => 'month_sign_id',
      'type' => 'type',
      'replenish_price' => 'replenish_price',
      'reward_num' => 'reward_num',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'activity_id',
      2 => 'month_sign_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'activity_id = ?',
      2 => 'month_sign_id = ?',
    ),
  ),
  'player_payment_order' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'order_id' => 'order_id',
      'player_id' => 'player_id',
      'payment_id' => 'payment_id',
      'status' => 'status',
      'type' => 'type',
      'type_id' => 'type_id',
      'channel' => 'channel',
      'mode' => 'mode',
      'delivery_time' => 'delivery_time',
      'create_time' => 'create_time',
      'total_fee' => 'total_fee',
      'rmb_fee' => 'rmb_fee',
      'from' => 'from',
      'sub_from' => 'sub_from',
      'description' => 'description',
      'extra' => 'extra',
      'os' => 'os',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'player_period_boss' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'period' => 'period',
      'score' => 'score',
      'score_reward' => 'score_reward',
      'last_kill_time' => 'last_kill_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'period',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'period = ?',
    ),
  ),
  'player_pve_day' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'day' => 'day',
      'period' => 'period',
      'num' => 'num',
      'points' => 'points',
      'buy_times' => 'buy_times',
      'streak_win' => 'streak_win',
      'win' => 'win',
      'reward_join_times' => 'reward_join_times',
      'reward_win_times' => 'reward_win_times',
      'max_streak_win' => 'max_streak_win',
      'reward_streak_win' => 'reward_streak_win',
      'create_time' => 'create_time',
      'update_time' => 'update_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'day',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'day = ?',
    ),
  ),
  'player_pve_day_match' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'day' => 'day',
      'type' => 'type',
      'period' => 'period',
      'match_uid' => 'match_uid',
      'finish_time' => 'finish_time',
      'match_time' => 'match_time',
      'extra' => 'extra',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'day',
      2 => 'type',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'day = ?',
      2 => 'type = ?',
    ),
  ),
  'player_pve_period' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'period' => 'period',
      'points' => 'points',
      'create_time' => 'create_time',
      'last_day' => 'last_day',
      'win' => 'win',
      'lose' => 'lose',
      'points_reward' => 'points_reward',
      'update_time' => 'update_time',
      'rank' => 'rank',
      'reward_time' => 'reward_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'period',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'period = ?',
    ),
  ),
  'player_redeem_code' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'redeem_id' => 'redeem_id',
      'channel' => 'channel',
      'batch' => 'batch',
      'channel_batch' => 'channel_batch',
      'redeem_content' => 'redeem_content',
      'third_redeem_content' => 'third_redeem_content',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'player_resource' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'glamour' => 'glamour',
      'diamond' => 'diamond',
      'gold' => 'gold',
      'scout' => 'scout',
      'star' => 'star',
      'upgrade' => 'upgrade',
      'potential' => 'potential',
      'point' => 'point',
      'work' => 'work',
      'admission' => 'admission',
      'skin_ticket' => 'skin_ticket',
      'exp' => 'exp',
      'agreement' => 'agreement',
      'challenge' => 'challenge',
      'break' => 'break',
      'tower_ticket' => 'tower_ticket',
      'honor' => 'honor',
      'boss_ticket' => 'boss_ticket',
      'boss_gold' => 'boss_gold',
      'boss_personal_gold' => 'boss_personal_gold',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'player_season' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'type' => 'type',
      'max_level' => 'max_level',
      'level' => 'level',
      'level_period' => 'level_period',
      'max_ability' => 'max_ability',
      'match_times' => 'match_times',
      'regular_win' => 'regular_win',
      'regular_lose' => 'regular_lose',
      'playin_win' => 'playin_win',
      'playin_lose' => 'playin_lose',
      'playoff_win' => 'playoff_win',
      'playoff_lose' => 'playoff_lose',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'type',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'type = ?',
    ),
  ),
  'player_season_date' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'date' => 'date',
      'player_id' => 'player_id',
      'win' => 'win',
      'lose' => 'lose',
    ),
    'primaries' => 
    array (
      0 => 'date',
      1 => 'player_id',
    ),
    'conditions' => 
    array (
      0 => 'date = ?',
      1 => 'player_id = ?',
    ),
  ),
  'player_season_honor' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'period' => 'period',
      'player_id' => 'player_id',
      'type' => 'type',
      'num' => 'num',
      'reward_time' => 'reward_time',
    ),
    'primaries' => 
    array (
      0 => 'period',
      1 => 'player_id',
      2 => 'type',
    ),
    'conditions' => 
    array (
      0 => 'period = ?',
      1 => 'player_id = ?',
      2 => 'type = ?',
    ),
  ),
  'player_season_reward' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'period' => 'period',
      'player_id' => 'player_id',
      'season_reward_type' => 'season_reward_type',
      'num' => 'num',
    ),
    'primaries' => 
    array (
      0 => 'period',
      1 => 'player_id',
      2 => 'season_reward_type',
    ),
    'conditions' => 
    array (
      0 => 'period = ?',
      1 => 'player_id = ?',
      2 => 'season_reward_type = ?',
    ),
  ),
  'player_season_reward_date' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'date' => 'date',
      'player_id' => 'player_id',
      'season_reward_id' => 'season_reward_id',
      'reward_time' => 'reward_time',
      'reward_times' => 'reward_times',
    ),
    'primaries' => 
    array (
      0 => 'date',
      1 => 'player_id',
      2 => 'season_reward_id',
    ),
    'conditions' => 
    array (
      0 => 'date = ?',
      1 => 'player_id = ?',
      2 => 'season_reward_id = ?',
    ),
  ),
  'player_season_reward_period' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'period' => 'period',
      'player_id' => 'player_id',
      'season_reward_id' => 'season_reward_id',
      'reward_time' => 'reward_time',
    ),
    'primaries' => 
    array (
      0 => 'period',
      1 => 'player_id',
      2 => 'season_reward_id',
    ),
    'conditions' => 
    array (
      0 => 'period = ?',
      1 => 'player_id = ?',
      2 => 'season_reward_id = ?',
    ),
  ),
  'player_society' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'society_id' => 'society_id',
      'state' => 'state',
      'active' => 'active',
      'create_time' => 'create_time',
      'quit_time' => 'quit_time',
      'last_player_society_id' => 'last_player_society_id',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'player_society_detail' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'society_id' => 'society_id',
      'quit_times' => 'quit_times',
      'last_quit_time' => 'last_quit_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'society_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'society_id = ?',
    ),
  ),
  'player_society_master' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_society_id' => 'player_society_id',
      'last_player_society_id' => 'last_player_society_id',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'player_society_sign' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'sign_type' => 'sign_type',
      'day' => 'day',
      'sign_num' => 'sign_num',
      'last_sign_time' => 'last_sign_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'sign_type',
      2 => 'day',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'sign_type = ?',
      2 => 'day = ?',
    ),
  ),
  'player_society_sign_task_reward' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'task_id' => 'task_id',
      'day' => 'day',
      'reward_time' => 'reward_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'task_id',
      2 => 'day',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'task_id = ?',
      2 => 'day = ?',
    ),
  ),
  'player_stadium' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'master_mascot_id' => 'master_mascot_id',
      'match_flow' => 'match_flow',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'player_stadium_advertiser' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'stadium_area_id' => 'stadium_area_id',
      'advertiser_id' => 'advertiser_id',
      'siging_time' => 'siging_time',
      'siging_end_time' => 'siging_end_time',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'stadium_area_id',
      2 => 'advertiser_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'stadium_area_id = ?',
      2 => 'advertiser_id = ?',
    ),
  ),
  'player_stadium_build' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'stadium_area_id' => 'stadium_area_id',
      'start_time' => 'start_time',
      'end_time' => 'end_time',
      'level' => 'level',
      'status' => 'status',
      'timer_id' => 'timer_id',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'stadium_area_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'stadium_area_id = ?',
    ),
  ),
  'player_stadium_revenue' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'period' => 'period',
      'ticket_revenue' => 'ticket_revenue',
      'shop_revenue' => 'shop_revenue',
      'restaurant_revenue' => 'restaurant_revenue',
      'addmission_revenue' => 'addmission_revenue',
      'courtship_revenue' => 'courtship_revenue',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'period',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'period = ?',
    ),
  ),
  'player_stage' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'curr_chapter_id' => 'curr_chapter_id',
      'curr_stage_id' => 'curr_stage_id',
      'last_chapter_id' => 'last_chapter_id',
      'last_stage_id' => 'last_stage_id',
      'curr_fail_num' => 'curr_fail_num',
      'on_hook_period' => 'on_hook_period',
      'on_hook_last_time' => 'on_hook_last_time',
      'on_hook_reward' => 'on_hook_reward',
      'fast_train_period' => 'fast_train_period',
      'fast_train_used_num' => 'fast_train_used_num',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'player_stage_chapter' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'chapter_id' => 'chapter_id',
      'fight_stage_num' => 'fight_stage_num',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'chapter_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'chapter_id = ?',
    ),
  ),
  'player_stage_drop_type' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'type' => 'type',
      'start_time' => 'start_time',
      'num' => 'num',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'type',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'type = ?',
    ),
  ),
  'player_stage_on_hook' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'on_hook_start_time' => 'on_hook_start_time',
      'stage_id' => 'stage_id',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'on_hook_start_time',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'on_hook_start_time = ?',
    ),
  ),
  'player_stage_task_reward' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'task_id' => 'task_id',
      'gain_reward_time' => 'gain_reward_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'task_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'task_id = ?',
    ),
  ),
  'player_tactics' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'tactics_id' => 'tactics_id',
      'type' => 'type',
      'level' => 'level',
      'experience' => 'experience',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'tactics_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'tactics_id = ?',
    ),
  ),
  'player_team_icon_detail' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'team_con_id' => 'team_con_id',
      'team_id' => 'team_id',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'team_con_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'team_con_id = ?',
    ),
  ),
  'player_team_skin' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'used_team_skin_id' => 'used_team_skin_id',
      'is_open_rand' => 'is_open_rand',
      'last_rank_time' => 'last_rank_time',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'player_team_skin_detail' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'team_skin_id' => 'team_skin_id',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'team_skin_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'team_skin_id = ?',
    ),
  ),
  'player_title' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'title_id' => 'title_id',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'title_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'title_id = ?',
    ),
  ),
  'player_tower' =>
  array (
    'fields' =>
    array (
      'player_id' => 'player_id',
      'last_tower_id' => 'last_tower_id',
      'last_floor' => 'last_floor',
      'buy_time' => 'buy_time',
      'reward_time' => 'reward_time',
      'rank' => 'rank',
    ),
    'primaries' =>
    array (
      0 => 'player_id',
    ),
    'conditions' =>
    array (
      0 => 'player_id = ?',
    ),
  ),
  'player_tower_batch' =>
  array (
    'fields' =>
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'batch_no' => 'batch_no',
      'last_floor' => 'last_floor',
      'last_tower_id' => 'last_tower_id',
      'filter_floor' => 'filter_floor',
      'tower_buff_list' => 'tower_buff_list',
      'create_time' => 'create_time',
    ),
    'primaries' =>
    array (
      0 => 'player_id',
      1 => 'batch_no',
    ),
    'conditions' =>
    array (
      0 => 'player_id = ?',
      1 => 'batch_no = ?',
    ),
  ),
  'player_tower_chapter_reward' =>
  array (
    'fields' =>
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'chapter_id' => 'chapter_id',
      'create_time' => 'create_time',
    ),
    'primaries' =>
    array (
      0 => 'player_id',
      1 => 'chapter_id',
    ),
    'conditions' =>
    array (
      0 => 'player_id = ?',
      1 => 'chapter_id = ?',
    ),
  ),
  'player_tower_floor' =>
  array (
    'fields' =>
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'batch_no' => 'batch_no',
      'floor' => 'floor',
      'tower_buff_list' => 'tower_buff_list',
      'selected_tower_buff' => 'selected_tower_buff',
      'is_selected' => 'is_selected',
      'create_time' => 'create_time',
    ),
    'primaries' =>
    array (
      0 => 'player_id',
      1 => 'batch_no',
      2 => 'floor',
    ),
    'conditions' =>
    array (
      0 => 'player_id = ?',
      1 => 'batch_no = ?',
      2 => 'floor = ?',
    ),
  ),
  'player_tower_current' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'batch_no' => 'batch_no',
      'reset_times' => 'reset_times',
      'player_id' => 'player_id',
      'fail_num' => 'fail_num',
      'star' => 'star',
      'used_star' => 'used_star',
      'tower_buff_list' => 'tower_buff_list',
      'tower_id' => 'tower_id',
      'pre_tower_id' => 'pre_tower_id',
      'tower_type_id' => 'tower_type_id',
      'ability' => 'ability',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'batch_no',
      1 => 'reset_times',
      2 => 'player_id',
    ),
    'conditions' => 
    array (
      0 => 'batch_no = ?',
      1 => 'reset_times = ?',
      2 => 'player_id = ?',
    ),
  ),
  'player_tower_current_floor' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'batch_no' => 'batch_no',
      'player_id' => 'player_id',
      'reset_times' => 'reset_times',
      'floor' => 'floor',
      'tower_buff_list' => 'tower_buff_list',
      'selected_tower_buff' => 'selected_tower_buff',
      'is_selected' => 'is_selected',
      'create_time' => 'create_time',
      'star' => 'star',
    ),
    'primaries' => 
    array (
      0 => 'batch_no',
      1 => 'player_id',
      2 => 'reset_times',
      3 => 'floor',
    ),
    'conditions' => 
    array (
      0 => 'batch_no = ?',
      1 => 'player_id = ?',
      2 => 'reset_times = ?',
      3 => 'floor = ?',
    ),
  ),
  'player_tower_fight_detail' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'batch_no' => 'batch_no',
      'reset_times' => 'reset_times',
      'player_id' => 'player_id',
      'tower_id' => 'tower_id',
      'tower_type_id' => 'tower_type_id',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'batch_no',
      1 => 'reset_times',
      2 => 'player_id',
      3 => 'tower_id',
    ),
    'conditions' => 
    array (
      0 => 'batch_no = ?',
      1 => 'reset_times = ?',
      2 => 'player_id = ?',
      3 => 'tower_id = ?',
    ),
  ),
  'player_tower_floor_reward' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'batch_no' => 'batch_no',
      'player_id' => 'player_id',
      'floor' => 'floor',
      'reward_detail' => 'reward_detail',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'batch_no',
      1 => 'player_id',
      2 => 'floor',
    ),
    'conditions' => 
    array (
      0 => 'batch_no = ?',
      1 => 'player_id = ?',
      2 => 'floor = ?',
    ),
  ),
  'player_tower_max_type' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'tower_id' => 'tower_id',
      'tower_type_id' => 'tower_type_id',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'tower_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'tower_id = ?',
    ),
  ),
  'player_tower_reset' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'batch_no' => 'batch_no',
      'player_id' => 'player_id',
      'num' => 'num',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'batch_no',
      1 => 'player_id',
    ),
    'conditions' => 
    array (
      0 => 'batch_no = ?',
      1 => 'player_id = ?',
    ),
  ),
  'player_trigger_gift' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'player_id' => 'player_id',
      'trigger_gift_id' => 'trigger_gift_id',
      'status' => 'status',
      'buy_time' => 'buy_time',
      'close_time' => 'close_time',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'player_id',
      1 => 'trigger_gift_id',
    ),
    'conditions' => 
    array (
      0 => 'player_id = ?',
      1 => 'trigger_gift_id = ?',
    ),
  ),
  'redeem_code' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'used_times' => 'used_times',
      'is_finish' => 'is_finish',
      'finish_time' => 'finish_time',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'season' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'type' => 'type',
      'period' => 'period',
      'level' => 'level',
      'num' => 'num',
      'create_time' => 'create_time',
      'regular_time' => 'regular_time',
      'fight_num' => 'fight_num',
      'playin_time' => 'playin_time',
      'playin_round' => 'playin_round',
      'playoff_time' => 'playoff_time',
      'playoff_round' => 'playoff_round',
      'champion' => 'champion',
      'mid_group_time' => 'mid_group_time',
      'mid_round' => 'mid_round',
      'mid_playoff_time' => 'mid_playoff_time',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'season_honor' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'season_id' => 'season_id',
      'honor_id' => 'honor_id',
      'pos' => 'pos',
      'player_id' => 'player_id',
      'snap_player' => 'snap_player',
      'snap_card' => 'snap_card',
      'score' => 'score',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'season_id',
      1 => 'honor_id',
      2 => 'pos',
    ),
    'conditions' => 
    array (
      0 => 'season_id = ?',
      1 => 'honor_id = ?',
      2 => 'pos = ?',
    ),
  ),
  'season_team' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'season_id' => 'season_id',
      'team_id' => 'team_id',
      'npc_id' => 'npc_id',
      'player_id' => 'player_id',
      'period' => 'period',
      'honor' => 'honor',
      'level' => 'level',
      'out_level' => 'out_level',
      'out_stage' => 'out_stage',
      'out_round' => 'out_round',
      'win' => 'win',
      'lose' => 'lose',
      'streak_win' => 'streak_win',
      'player_win' => 'player_win',
      'player_lose' => 'player_lose',
      'division' => 'division',
      'join_time' => 'join_time',
      'rank' => 'rank',
      'diff_score' => 'diff_score',
      'total_score' => 'total_score',
      'finally_rank' => 'finally_rank',
      'reward_id' => 'reward_id',
      'report_time' => 'report_time',
      'playin_match_id' => 'playin_match_id',
      'playoff_match_id' => 'playoff_match_id',
      'match_status' => 'match_status',
      'mid_group_rank' => 'mid_group_rank',
      'mid_promote' => 'mid_promote',
      'mid_out_round' => 'mid_out_round',
      'mid_reward_id' => 'mid_reward_id',
      'mid_diff_score' => 'mid_diff_score',
      'mid_total_score' => 'mid_total_score',
      'mid_win' => 'mid_win',
      'mid_lose' => 'mid_lose',
      'mid_player_win' => 'mid_player_win',
      'mid_player_lose' => 'mid_player_lose',
      'mid_report_time' => 'mid_report_time',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'society' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'name' => 'name',
      'slogan' => 'slogan',
      'verify_type' => 'verify_type',
      'image_list' => 'image_list',
      'num' => 'num',
      'level' => 'level',
      'exp' => 'exp',
      'ability' => 'ability',
      'max_num' => 'max_num',
      'leader' => 'leader',
      'sub_leader_1' => 'sub_leader_1',
      'sub_leader_2' => 'sub_leader_2',
      'state' => 'state',
      'creater' => 'creater',
      'create_time' => 'create_time',
      'dismiss_time' => 'dismiss_time',
      'check_apply_time' => 'check_apply_time',
      'purchase_gift_id' => 'purchase_gift_id',
      'refresh_purchase_gift_day' => 'refresh_purchase_gift_day',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'player_coach_lineup_cards' =>
  array (
    'fields' =>
    array (
      'id' => 'id',
      'lineup_id' => 'lineup_id',
      'pos' => 'pos',
      'cards_id' => 'cards_id',
      'offense_addition' => 'offense_addition',
      'defense_addition' => 'defense_addition',
    ),
    'primaries' =>
    array (
      0 => 'lineup_id',
      1 => 'pos',
    ),
    'conditions' =>
    array (
      0 => 'lineup_id = ?',
      1 => 'pos = ?',
    ),
  ),
  'society_log' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'type' => 'type',
      'society_id' => 'society_id',
      'content' => 'content',
      'create_time' => 'create_time',
    ),
    'primaries' => 
    array (
      0 => 'id',
    ),
    'conditions' => 
    array (
      0 => 'id = ?',
    ),
  ),
  'society_sign' => 
  array (
    'fields' => 
    array (
      'id' => 'id',
      'society_id' => 'society_id',
      'day' => 'day',
      'active' => 'active',
    ),
    'primaries' => 
    array (
      0 => 'society_id',
      1 => 'day',
    ),
    'conditions' => 
    array (
      0 => 'society_id = ?',
      1 => 'day = ?',
    ),
  ),
);