<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Arsip;
use App\Models\AuditLog;
use App\Models\Folder;
use App\Models\Organisasi;
use App\Models\User;

final class DashboardController extends Controller
{
    public function index(): void
    {
        if (!auth_check()) {
            redirect('login');
        }

        $user    = auth_user();
        $isStaff = in_array($user['role'], [ROLE_DEVELOPER, ROLE_ADMIN], true);

        $data = [
            'title'         => 'Dashboard',
            'user'          => $user,
            'scopeAll'      => sees_all_arsip($user),
            'statusCount'   => Arsip::countByStatus($user),
            'arsipTotal'    => Arsip::countAccessible($user),
            'recentArsip'   => Arsip::listAccessible($user, [], 10),
            'totalFolders'  => count(Folder::accessibleIds($user)),
            'totalDivisions'=> count(Organisasi::divisions()),
            'storageUsage'  => Arsip::sumSizeAccessible($user),
            'totalUsers'    => $isStaff ? array_sum(User::countByRole()) : null,
            'roleCount'     => $isStaff
                                ? User::countByRole()
                                : null,
            'recentLogs'    => $isStaff
                                ? AuditLog::recent(8)
                                : [],
            'positions'     => Organisasi::positionsForUser((int) $user['id']),
            'typeCounts'    => Folder::typeCounts($user),
        ];

        $this->view('dashboard/index', $data);
    }
}
