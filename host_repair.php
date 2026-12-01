<?php

require_once('../inc/util_basic.inc');
require_once('../inc/boinc_db.inc');
require_once('../inc/su_db.inc');

// fix problem where (because of a bug) lots of duplicate hosts got created.

function show_group($hosts) {
    $first = true;
    foreach ($hosts as $h) {
        echo sprintf("     %d %s %s %s %s %s %s\n",
            $h->id, $h->domain_name, $h->last_ip_addr, $h->os_name, $h->p_vendor, $h->p_model, date_str($h->rpc_time)
        );
        $hps = SUHostProject::enum("host_id=$h->id");
        foreach ($hps as $hp) {
            //echo sprintf("         %d: %f\n", $hp->project_id, $hp->cpu_ec);
        }
        if ($first) {
            $first = false;
            $hfirst = $h;
            continue;
        } else {
            if ($h->os_name != $hfirst->os_name) continue;
            if ($h->p_vendor != $hfirst->p_vendor) continue;
            if ($h->p_model != $hfirst->p_model) continue;
            echo "       would delete host $h->id\n";
            SUHostProject::delete_for_host($h->id);
            $h->delete();
            //exit;
        }
    }
}

function comp($a, $b) {
    if ($a->rpc_time < $b->rpc_time) return 1;
    if ($a->rpc_time > $b->rpc_time) return -1;
    return 0;
}

function host_info($h) {
    return $h->domain_name.$h->os_name.$h->p_vendor.$h->p_model;
}

function main() {
    $users = BoincUser::enum('', '');
    foreach ($users as $user) {
        echo "user $user->id\n";
        $hosts = BoincHost::enum("userid=$user->id", '');
        $names = [];
        foreach ($hosts as $h) {
            $names[] = host_info($h);
            //$names[] = $h->domain_name;
        }
        $names = array_unique($names);
        foreach ($names as $name) {
            $nhosts = [];
            foreach ($hosts as $h) {
                if (host_info($h) == $name) {
                    $nhosts[] = $h;
                }
            }
            $n = count($nhosts);
            if ($n>1) {
                usort($nhosts, 'comp');
                echo "User: $user->id $user->name\n";
                echo sprintf("   %s: %d\n", $name, $n);
                show_group($nhosts);
            }
        }
    }
}

main();
?>
