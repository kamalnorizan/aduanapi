<?php

namespace App\Policies;

use App\ComplaintStatus;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ComplaintPolicy
{
    /**
     * Determine whether the user can view the complaint.
     *
     * A complaint of another user is reported as not found, so its existence is not revealed.
     */
    public function view(User $user, Complaint $complaint): Response
    {
        return $this->owns($user, $complaint) ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * Determine whether the user can update the complaint or change its images.
     */
    public function update(User $user, Complaint $complaint): Response
    {
        return $this->allowWhileNew($user, $complaint, 'Aduan yang sedang diproses atau telah selesai tidak boleh dikemaskini.');
    }

    /**
     * Determine whether the user can delete the complaint.
     */
    public function delete(User $user, Complaint $complaint): Response
    {
        return $this->allowWhileNew($user, $complaint, 'Aduan yang sedang diproses atau telah selesai tidak boleh dipadam.');
    }

    /**
     * Allow the owner to change a complaint only while it still has the new status.
     */
    private function allowWhileNew(User $user, Complaint $complaint, string $deniedMessage): Response
    {
        if (! $this->owns($user, $complaint)) {
            return Response::denyAsNotFound();
        }

        return $complaint->status === ComplaintStatus::New->value
            ? Response::allow()
            : Response::deny($deniedMessage);
    }

    /**
     * Determine whether the complaint was submitted by the user.
     */
    private function owns(User $user, Complaint $complaint): bool
    {
        return (int) $complaint->user_id === (int) $user->id;
    }
}
