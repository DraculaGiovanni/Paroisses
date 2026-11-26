<?php

namespace App\Http\Requests\Admin\Creneau;

class UpdateCreneauRequest extends StoreCreneauRequest
{
    // Mêmes règles que la création : un créneau reste soit ponctuel, soit récurrent.
}
