<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Validation\Rule;
use Spatie\Permission\Traits\HasRoles;

use function PHPUnit\Framework\fileExists;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;
    use HasRoles;

    /**
     * Send the password reset notification.
     *
     * @param  string  $token
     * @return void
     */
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new \App\Notifications\TenantResetPassword($token));
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'ci',
        'matricula_profesional',
        'phone',
        'email',
        'profile',
        'status',
        'password',
        'firma_path',       // ← AGREGAR
        'firma_password',   // ← AGREGAR
        'puede_firmar_despacho',

    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
          'firma_password',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'puede_firmar_despacho' => 'boolean',
    ];


    public static function rules($id)
    {
        if($id <=0){
            return
            [
                'name' => 'required|min:3|max:50|string|unique:users',
                'ci' => 'required|min:10|max:13|unique:users',
                'matricula_profesional' => 'nullable|string|max:30|unique:users,matricula_profesional',
                'phone' => 'required',
                'email' => 'required|email|unique:users',
                'profile'=> ['required', Rule::exists('roles', 'name')],
                'status'=> 'required|not_in:elegir'
            ];
        }
        else
        {
            return
            [
                'name' => "required|min:3|max:50|string|unique:users,name,{$id}",
                'ci' => "required|min:10|max:13|unique:users,ci,{$id}",
                'matricula_profesional' => "nullable|string|max:30|unique:users,matricula_profesional,{$id}",
                'phone' => 'required',
                'email' => "required|email|unique:users,email,{$id}",
                'profile'=> ['required', Rule::exists('roles', 'name')],
                'status'=> 'required|not_in:elegir'
            ];
        }
    }

    public static $messages =[
        'name.required' => 'nombre requerido',
        'name.unique' => 'nombre ya esta en uso',
        'name.min' => 'nombre debe tener al menos 3 caracteres',
        'name.max' => 'nombre debe tener maximo 50 caracteres',
        'name.string' => 'nombre debe tener solo letras',

        'ci.required' => 'ci-ruc requerido',
        'ci.unique' => 'ci-ruc ya esta registrado en el sistema',
        'ci.min' => 'ci-ruc debe tener al menos 10 caracteres',
        'ci.max' => 'ci-ruc debe tener maximo 13 caracteres',

        'phone.required' => 'teléfono es requerido requerido',


        'email.required' => 'email es requerido',
        'email.unique' => 'email ya esta en uso',
        'email.email' => 'email es inválido',

        'status.required' => 'estado  es requerido',
        'status.not_in' => 'Seleccione un estado  válido',


        'password.required' => 'password requerido',
        'password.min' => 'password debe tener mínimo 3 caracteres',
        'profile.required' => 'perfil es requerido',
        'profile.not_in' => 'Seleccione un perfil válido'
    ];


 //relaciones

    public function image()
    {
        return $this->morphOne(Image::class, 'model')->withDefault();
    }

    public function facturas()
    {
        return $this->hasMany(Factura::class, 'user_id');
    }

   // accesores y mutators

   public function getAvatarAttribute()
   {
        // Central Admin fallback
        if (!function_exists('tenant') || !tenant()) {
            return 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&background=0D8ABC&color=fff';
        }
        
        // Tenant Logic
        $img = $this->image ? $this->image->file : null;
        if($img != null )
        {
            if(\Illuminate\Support\Facades\Storage::disk('public')->exists('avatars/'. $img))
                 return \Illuminate\Support\Facades\Storage::disk('public')->url('avatars/' . $img);
        }

        return asset('assets/img/default_avatar.svg');
   }


   public  function caja ()
   {
    return $this->hasOne(Caja::class);
   }

   // un usuaio tiene variuos arqueos

   public function arqueos()
   {
       return $this->hasMany(Arqueo::class);
   }

   public function especialidades(){
    return $this->belongsToMany(Especialidad::class, 'especialidad_usuario', 'usuario_id', 'especialidad_id');
   }


}
