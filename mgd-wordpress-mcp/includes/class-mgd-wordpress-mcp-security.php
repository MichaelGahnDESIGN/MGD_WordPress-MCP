<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class MGD_WordPress_MCP_Security {
 private static $instance=null;
 public static function instance(){if(null===self::$instance){self::$instance=new self();}return self::$instance;}
 private function __construct(){add_action('wp_abilities_api_init',array($this,'harden_abilities'),1000);add_filter('mcp_adapter_tools_list',array($this,'filter_discovery'),100,2);}
 public function harden_abilities(){ $ability='mgd-wordpress-mcp/upload-media-base64';if(function_exists('wp_has_ability')&&function_exists('wp_unregister_ability')&&wp_has_ability($ability)){wp_unregister_ability($ability);} }
 public static function profiles(){return array('read_only','content_editor','admin','full_access');}
 public static function profile(){ $p=sanitize_key((string)MGD_WordPress_MCP::setting('permission_profile','read_only'));return in_array($p,self::profiles(),true)?$p:'read_only';}
 public static function effective_profile(){
    $profiles=self::profiles();$rank=array_search(self::profile(),$profiles,true);
    $row=MGD_WordPress_MCP_Connect::connection();
    if(false===$row)return 'read_only';
    if(is_array($row)){ $other=array_search($row['profile']??'read_only',$profiles,true);$rank=min($rank,false===$other?0:$other); }
    return $profiles[$rank];
 }
 public static function is_full_access(){return 'full_access'===self::effective_profile();}
 public static function can_write(){return 'read_only'!==self::effective_profile()&&MGD_WordPress_MCP::setting('writes_enabled',false)&&current_user_can('edit_posts');}
 public static function can_admin(){return in_array(self::effective_profile(),array('admin','full_access'),true)&&MGD_WordPress_MCP::setting('maintenance_enabled',false);}
 public static function approval_required(){return !self::is_full_access();}
 public static function rate_limit($bucket='default',$limit=120,$window=60){$uid=get_current_user_id();$key='mgd_wpmcp_rate_'.md5($uid.'|'.$bucket);$data=get_transient($key);if(!is_array($data)){$data=array('count'=>0,'reset'=>time()+$window);}if(time()>$data['reset']){$data=array('count'=>0,'reset'=>time()+$window);}$data['count']++;set_transient($key,$data,$window);return $data['count']<=$limit;}
 public static function redact($value){if(is_array($value)){foreach($value as $k=>$v){if(preg_match('/pass|password|token|secret|authorization|api[_-]?key|pin/i',(string)$k)){$value[$k]='[REDACTED]';}else{$value[$k]=self::redact($v);}}return $value;}return $value;}
 public static function critical($slug){return in_array($slug,array('trash-content','update-plugin','update-theme','updraft-backup'),true);}
 public static function permitted($slug){
    $row=MGD_WordPress_MCP_Connect::connection();
    if(false===$row || 'upload-media-base64'===$slug || (is_array($row)&&'deny'===($row['tools'][$slug]??'')))return false;
    if(in_array($slug,array('updraft-backup','update-plugin','update-theme'),true))return self::can_admin();
    if(in_array('mgd-wordpress-mcp/'.$slug,MGD_WordPress_MCP_Abilities::write_ability_names(),true))return self::can_write();
    return true;
 }
 public static function authorize($slug,$input){
    if(!self::permitted($slug))return MGD_WordPress_MCP_Connect::error('tool_denied','Tool ist für dieses Profil oder diese Verbindung gesperrt.');
    $row=MGD_WordPress_MCP_Connect::connection();
    if((self::critical($slug)&&self::approval_required()) || (is_array($row)&&'approve'===($row['tools'][$slug]??'')))return MGD_WordPress_MCP_Approvals::authorize($slug,$input);
    return true;
 }
 public static function filter_mcp_tools($tools){
    return array_values(array_diff((array)$tools,array('mgd-wordpress-mcp/upload-media-base64')));
 }
 public function filter_discovery($tools,$server){
    if(!is_object($server)||!method_exists($server,'get_server_id')||'mgd-wordpress-mcp'!==$server->get_server_id())return $tools;
    return array_values(array_filter($tools,static function($tool) use ($server){
        $name=is_object($tool)&&method_exists($tool,'getName')?$tool->getName():($tool['name']??'');
        $slug='';
        if(method_exists($server,'get_mcp_tool')){
            $component=$server->get_mcp_tool($name);
            if($component&&method_exists($component,'get_observability_context')){
                $ability=$component->get_observability_context()['ability_name']??'';
                if(str_starts_with($ability,'mgd-wordpress-mcp/'))$slug=substr($ability,strlen('mgd-wordpress-mcp/'));
            }
        }
        if(!$slug&&str_starts_with($name,'mgd-wordpress-mcp-'))$slug=substr($name,strlen('mgd-wordpress-mcp-'));
        return in_array($slug,MGD_WordPress_MCP_Connect::tool_names(),true)&&self::permitted($slug);
    }));
 }
}
