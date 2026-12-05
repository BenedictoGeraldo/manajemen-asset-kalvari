<?php

namespace App\Traits;

use App\Models\TransaksiOwnerApproval;

trait HasOwnerApprovals
{
    public function ownerApprovals()
    {
        return $this->morphMany(TransaksiOwnerApproval::class, 'approvable');
    }

    public function needsOwnerApproval(): bool
    {
        if ($this->relationLoaded('ownerApprovals')) {
            return $this->ownerApprovals->isNotEmpty();
        }

        return $this->ownerApprovals()->exists();
    }

    public function hasPendingOwnerApproval(): bool
    {
        if ($this->relationLoaded('ownerApprovals')) {
            return $this->ownerApprovals->contains('status', TransaksiOwnerApproval::STATUS_PENDING);
        }

        return $this->ownerApprovals()->where('status', TransaksiOwnerApproval::STATUS_PENDING)->exists();
    }

    public function hasRejectedOwnerApproval(): bool
    {
        if ($this->relationLoaded('ownerApprovals')) {
            return $this->ownerApprovals->contains('status', TransaksiOwnerApproval::STATUS_REJECTED);
        }

        return $this->ownerApprovals()->where('status', TransaksiOwnerApproval::STATUS_REJECTED)->exists();
    }

    public function isOwnerApprovalComplete(): bool
    {
        return !$this->hasPendingOwnerApproval() && !$this->hasRejectedOwnerApproval();
    }
}
