<?php

namespace App\Policies;

use App\Models\Submission;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SubmissionPolicy
{
    public function view(User $user, Submission $submission): Response
    {
        if ($user->role === User::ROLE_INOVATOR) {
            return $submission->user_id === $user->id
                ? Response::allow()
                : Response::denyAsNotFound('Pengajuan tidak ditemukan.');
        }

        if (in_array($user->role, [User::ROLE_VERIFIKATOR, User::ROLE_ADMIN], true)) {
            return $submission->status !== Submission::STATUS_DRAFT
                ? Response::allow()
                : Response::deny('Pengajuan berstatus draft belum diajukan dan tidak dapat diakses.');
        }

        return Response::deny('Akses ditolak.');
    }

    public function update(User $user, Submission $submission): Response
    {
        if ($user->role !== User::ROLE_INOVATOR || $submission->user_id !== $user->id) {
            return Response::denyAsNotFound('Pengajuan tidak ditemukan.');
        }

        return $submission->bolehDiubah()
            ? Response::allow()
            : Response::deny('Pengajuan sudah dikirim dan tidak dapat diubah.');
    }

    public function delete(User $user, Submission $submission): Response
    {
        if ($user->role !== User::ROLE_INOVATOR || $submission->user_id !== $user->id) {
            return Response::denyAsNotFound('Pengajuan tidak ditemukan.');
        }

        return $submission->status === Submission::STATUS_DRAFT
            ? Response::allow()
            : Response::deny('Hanya pengajuan berstatus draft yang dapat dihapus.');
    }

    public function review(User $user, Submission $submission): Response
    {
        if (! in_array($user->role, [User::ROLE_VERIFIKATOR, User::ROLE_ADMIN], true)) {
            return Response::deny('Hanya verifikator atau admin yang dapat mereview pengajuan.');
        }

        return $submission->status !== Submission::STATUS_DRAFT
            ? Response::allow()
            : Response::deny('Pengajuan berstatus draft belum diajukan dan tidak dapat direview.');
    }
}
