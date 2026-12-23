<span class="badge {{ match ($status->value) { 'pending' => 'new', 'approved' => 'quoted', 'completed' => 'confirmed', 'rejected' => 'cancelled', default => '' } }}">{{ $status->label() }}</span>
