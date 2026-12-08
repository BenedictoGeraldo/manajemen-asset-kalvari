<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Department;
use App\Models\User;

/**
 * Pengecekan akses departemen untuk aset (dipakai bersama oleh controller aset & unit aset).
 * Admin Divisi hanya boleh mengakses departemennya sendiri dan sub-departemen langsung di bawahnya.
 */
trait AuthorizesAsetDepartment
{
    protected function canAccessDepartmentId(User $user, int $departmentId): bool
    {
        if ($user->canAccessAllDepartments()) {
            return true;
        }

        if (!$user->isAdminDivisi()) {
            return true;
        }

        if (!$user->department_id) {
            return false;
        }

        if ((int) $user->department_id === (int) $departmentId) {
            return true;
        }

        // Cek apakah departemen target adalah sub-departemen dari departemen user
        $targetDept = Department::find($departmentId);

        return $targetDept && (int) $targetDept->parent_id === (int) $user->department_id;
    }
}
