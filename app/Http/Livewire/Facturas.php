<?php

namespace App\Http\Livewire;

use App\Models\Category;
use App\Models\Customer;
use App\Models\DetalleFactura;
use App\Models\Factura;
use App\Models\FacturaImpuesto;
use App\Models\Product;
use App\Models\User;
use App\Models\PaymentMethod;
use App\Models\XmlFactura;
use Livewire\Component;
use App\Traits\CartTrait;
use App\Traits\PdfTrait;
use DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB as FacadesDB;
use Illuminate\Support\Facades\Log; // Added Log
use App\Services\XmlGeneratorService; // Added Service
use App\Services\SignatureService; // Added Service
use App\Services\SriSoapService; // Added Service
use App\Jobs\SendInvoiceEmail;
use App\Http\Controllers\PdfController;
//use Codedge\Fpdf\Facades\Fpdf;
use Codedge\Fpdf\Fpdf\Fpdf;
//use Barryvdh\DomPDF\Facade as PDF;
//use Barryvdh\DomPDF\PDF as PDF;
use PhpParser\Node\Stmt\Return_;

class Facturas extends Component
{

    protected $listeners = ['cancelSale'];

     //traits
     use CartTrait, PdfTrait;

     // propiedades generales
    public  $cash, $searchCustomer, $searchProduct, $customer_id =null,
     $changes,  $customerSelected ="Seleccionar Cliente", $productSelected = "Buscar producto",$productNameSelected="",$productChangesSelected="",
     $claveAcceso ='', $secuencial ='', $fechaFactura, $paymentMethods = [], $selectedPaymentMethod = '01';

    // Registro rápido de cliente
    public $showCreateCustomer = false;
    public $q_businame, $q_valueidenti, $q_typeidenti = 'ci', $q_address, $q_phone, $q_email;
    public $q_estado_civil, $q_profesion_ocupacion, $q_canton_id, $q_notes;
    public $q_cantones = [];

    // mostrar y activar panels
    public $showListProducts = false, $tabProducts =  true, $tabCategories = false;

     //collections
     public $productsList =[], $customers =[], $products = [];

     //info del carrito
    public $totalCart = 0, $itemsCart= 0, $contentCart=[];

    //totales
    public $subTotSinImpuesto =0;
    public $subtotalSinImpuestos = 0; // Total de productos sin impuestos


     // producto seleccionado
     public $productIdSelected;

     // impuestos
     public  $totalDscto=0;

     //dinamicos para la tabla
    // public $subtotal0 = 0, $subtotal15 = 0, $totalImpuesto15 =0;
      public  $impuestos = [];  // Ejemplo: ['IVA 15' => 5.00, 'ICE 3101' => 2.00]
     public $subtotales = []; // Ejemplo: ['IVA 15' => 30.00, 'ICE 3101' => 10.00]

     protected $paginationTheme = "bootstrap";

     public $estadoCaja;
     public $sinEmpresa = false; // true cuando aún no hay datos de empresa configurados

     public $sinCertificado = false; // true cuando el certificado de facturación no es válido
     public $certificadoMensaje = '';
     public $monto_externo = null;
     public $pago_juicio_id = null; // ID del pago de juicios que se está facturando
     public $consulta_id = null; // ID de la consulta que se está facturando


     // carga al inicio

      public function mount()
     {

        $empresa = app(\App\Services\EmpresaConfiguracionService::class)->empresa();
        if (!$empresa['ok']) {
            $this->sinEmpresa = true;
            return;
        }

        $certificado = app(\App\Services\CertificadoFacturacionService::class)->estado();
        $this->sinCertificado = !$certificado['ok'];
        $this->certificadoMensaje = $certificado['message'];

        $fact  = new Factura();
         $this->claveAcceso = $fact->claveAcceso();
         $this->secuencial = $fact->secuencial();
        $this->validaCaja();
        $this->paymentMethods = PaymentMethod::active();
        //$this->recalcularTotales();

        // CAPTURAR CLIENTE DESDE JUICIOS
        if (request()->has('cliente_id')) {
            $cliente = \App\Models\Customer::find(request('cliente_id'));
            if ($cliente) {
                $this->customer_id = $cliente->id;
                $this->customerSelected = $cliente->businame;
            }
        }

        // CAPTURAR MONTO Y PAGO_ID DESDE JUICIOS → AUTO-AGREGAR AL CARRITO
        if (request()->has('monto_pago') && request()->has('pago_id')) {
            $monto = floatval(request('monto_pago'));
            $this->pago_juicio_id = request('pago_id');

            // Buscar un producto/servicio para usarlo como vehículo en la factura
            $producto = Product::where('es_servicio', true)
                ->where('name', 'like', '%Honorario%')
                ->first();

            // Si no existe un servicio "Honorario", tomamos cualquier servicio
            if (!$producto) {
                $producto = Product::where('es_servicio', true)->first();
            }

            if ($producto) {
                // Sobrescribir precio con el monto exacto del pago
                $producto->price = $monto;
                $producto->price2 = $monto;
                // Sobrescribir nombre para que se vea claramente en la factura
                $producto->name = 'Honorarios Profesionales - Pago Juicio';

                // Agregar directamente al carrito
                $cart = new \App\Services\Cart();
                $cart->addProduct($producto, 1, '');
            }
        }

        // CAPTURAR CONSULTA → AUTO-AGREGAR AL CARRITO (puede cambiar de cliente en el carrito;
        // si cancela/vacía el carrito no queda ningún rastro: el borrador nace solo al emitir)
        if (request()->has('consulta_id')) {
            $con = \App\Models\Consulta::with('customer')->find(request('consulta_id'));
            if ($con && $con->estado_pago === 'pagada' && !$con->factura_id && $con->customer) {
                $this->consulta_id = $con->id;
                $this->customer_id = $con->customer_id;
                $this->customerSelected = $con->customer->businame;

                $serv = Product::where('code', 'SERV-CONSULTA')->first();
                if (!$serv) {
                    $serv = Product::where('es_servicio', true)->first();
                }
                if ($serv) {
                    // El servicio de consulta siempre lleva IVA 0% (si se lo quitaron, reponer)
                    $iva0 = \App\Models\Impuesto::where('codigo', '2')->where('codigo_porcentaje', 0)->first();
                    if ($iva0) {
                        $serv->impuestos()->syncWithoutDetaching([$iva0->id]);
                    }
                    $serv->price = (float) $con->costo;
                    $serv->price2 = (float) $con->costo;
                    $serv->name = 'Servicio de consulta legal #' . $con->id;
                    $cartC = new \App\Services\Cart();
                    $cartC->addProduct($serv, 1, '');
                }
            }
        }
     }



     public function render()
     {

         if ($this->sinEmpresa) {
             return view('livewire.facturas.sin-empresa')
                 ->layout('layouts.theme.app');
         }

         if ($this->sinCertificado) {
             return view('livewire.facturas.sin-certificado', [
                 'mensaje' => $this->certificadoMensaje,
             ])->layout('layouts.theme.app');
         }

         $this->fechaFactura =  Carbon::now()->format('d-m-Y');

      // dd($this->secuencial , $this->claveAcceso);
      // dd($this->claveAcceso);
        // $this->validaCaja(); // Moved to mount for performance
        if(strlen($this->searchCustomer) > 0)
            $this->customers =  Customer::where('businame','like',"%{$this->searchCustomer}%")
             ->orderBy('businame','asc')->limit(5)->get(); // Optimizado: SQL Limit
        else
            $this->customers =  Customer::orderBy('businame','asc')->limit(5)->get(); // Optimizado: SQL Limit
            //$this->totalCart = $this->getTotalCart();
            $this->itemsCart = $this->getItemsCart();
           // $this->subTotSinImpuesto =  $this->getTotalSICart();
            $this->contentCart = $this->getContentCart();
            $this->recalcularTotales();

            if(strlen($this->searchProduct) > 0) {
                $this->products = Product::where('name', 'like', "%{$this->searchProduct}%")
                    ->where(function ($query){
                        $query->where('stock','>',0)
                            ->orWhere('es_servicio', true);
                    })->orderBy('created_at', 'desc') // Ordena por fecha de creación para mostrar los más recientes primero
                    ->limit(5) // Trae solo los primeros 5 resultados
                    ->get();
            } else {
                $this->products = Product::where(function ($query){
                    $query->where('stock','>',0)
                        ->orWhere('es_servicio', true);
                        })->orderBy('created_at', 'desc') // Ordena los más recientes primero
                        ->limit(5) // Trae solo los primeros 5
                        ->get();
            }

            //dd($this->products);

        return view('livewire.facturas.component', [
            'categories' => $this->tabCategories ? Category::orderBy('name','asc')->get() : [],
        ])
        ->layout('layouts.theme.app');

    }



    public function  validaCaja()
    {

        $settings = \App\Models\Setting::first();
        if ($settings && !$settings->enable_caja) {
            $this->estadoCaja = 'abierta'; // Estado abierto simulado para permitir facturación
            return;
        }

        $user_id  =  Auth()->user()->id;
        $usuario = User::find($user_id);
        $this->estadoCaja = $usuario->caja->status ?? 'nocajasasignadas' ;

    }

    public function setTabActive($tabName)
    {
        if ($tabName == 'tabProducts') {
            $this->tabProducts = true;
            $this->tabCategories = false;
        }
        else
        {
            $this->tabProducts = false;
            $this->showListProducts = false;
            $this->tabCategories = true;
        }
    }

    public function noty($msg, $eventName= 'noty', )
    {
        $this->dispatchBrowserEvent($eventName, ['msg' => $msg, 'type' => 'success']);
    }

    //operaciones con el carrito
    public function getProductsByCategory($category_id)
    {
        $this->showListProducts =  true;
        $this->productsList = Product::where('category_id', $category_id)
                        ->where(function ($query) {
                            $query->where('stock', '>', 0)
                                ->orWhere('es_servicio', true);
                        })
                        ->get();
     }

    public function add2Cart(Product $product)
    {
        //nuevo si recibims un monto externo (desde juicios)
        if($this->monto_externo) {
            $product->price = $this->monto_externo;
            $product->price2 = $this->monto_externo;
        }

       $this->addProductCart($product, 1, $this->changes);
       $this->changes = '';
       $this->recalcularTotales();
        $this->monto_externo = null; // Reset monto_externo after adding to cart
       //$this->subTotSinImpuesto = $this->subTotSinImpuesto + $product->price;
       //dd($this->subTotSinImpuesto);
    }

    public function increaseQty(Product $product, $cant=1)
    {
        $this->updateQtyCart($product, $cant);
        $this->recalcularTotales();
    }

    public function decreaseQty($productId)
    {
        $this->decreaseQtyCart($productId);
        $this->recalcularTotales();
    }

    public function removeFromCart($id)
    {
        $this->removeProductCart($id);
        $this->recalcularTotales();
    }

    public function updateQty(Product $product, $cant=1)
    {
        //para validar si hay las suficientes existencias en bbd y poder vender
        if($cant  + $this->countInCart($product->id) > $product->stock){
            $this->noty('STOCK INSUFICIENTE','noty','error');
            return;
        }
        if ($cant <= 0){

            $this->removeProductCart($product->id);
            $this->recalcularTotales();
        }
        else{
            $this->replaceQuantityCart($product->id, $cant);
            $this->recalcularTotales();
        }

    }

      // para los cambios en el modal
      public function removeChanges()
      {
          $this->clearChanges($this->productIdSelected);
          $this->dispatchBrowserEvent('close-modal-changes'); // evento que va al front para cerrar el modal (a traves de JS)

      }

      public function addChanges($changes)
      {
          $this->addChanges2Product($this->productIdSelected, $changes);
          $this->dispatchBrowserEvent('close-modal-changes');
      }

      // Optimización: Selección directa por ID
      public function selectCustomer($id, $name)
      {
          $this->customer_id = $id;
          $this->customerSelected = $name;
          $this->dispatchBrowserEvent('close-customer-modal');
      }

      public function updatedCustomerSelected()
      {
          $this->dispatchBrowserEvent('close-customer-modal');
      }

      public function showCreateCustomer()
      {
          $this->showCreateCustomer = true;
          $this->resetQuickCustomer();
          if (empty($this->q_cantones)) {
              $this->q_cantones = \App\Models\Canton::orderBy('nombre', 'asc')->get();
          }
          if($this->searchCustomer && is_numeric($this->searchCustomer)) {
              $this->q_valueidenti = $this->searchCustomer;
          } elseif($this->searchCustomer) {
              $this->q_businame = $this->searchCustomer;
          }
      }

      public function hideCreateCustomer()
      {
          $this->showCreateCustomer = false;
      }

      public function resetQuickCustomer()
      {
          $this->reset(
              'q_businame', 'q_valueidenti', 'q_typeidenti', 'q_address', 'q_phone', 'q_email',
              'q_estado_civil', 'q_profesion_ocupacion', 'q_canton_id', 'q_notes'
          );
          $this->q_typeidenti = 'ci';
      }

      public function saveQuickCustomer()
      {
          $this->validate([
              'q_businame' => 'required|min:3',
              'q_valueidenti' => 'required|unique:customers,valueidenti',
              'q_typeidenti' => 'required|in:ci,ruc,06',
              'q_email' => 'nullable|email|unique:customers,email',
              'q_estado_civil' => 'nullable|string|max:50',
              'q_profesion_ocupacion' => 'nullable|string|max:150',
              'q_canton_id' => 'nullable|exists:cantones,id',
              'q_notes' => 'nullable|string|max:250',
          ], [
              'q_businame.required' => 'El nombre es requerido',
              'q_valueidenti.required' => 'La identificación es requerida',
              'q_valueidenti.unique' => 'La identificación ya está registrada',
              'q_email.email' => 'Correo inválido',
              'q_email.unique' => 'El correo ya está registrado'
          ]);

          try {
              $customer = Customer::create([
                  'businame' => $this->q_businame,
                  'valueidenti' => $this->q_valueidenti,
                  'typeidenti' => $this->q_typeidenti,
                  'address' => $this->q_address ?: 'S/N',
                  'estado_civil' => $this->q_estado_civil ?: null,
                  'profesion_ocupacion' => $this->q_profesion_ocupacion ?: null,
                  'canton_id' => $this->q_canton_id ?: null,
                  'phone' => $this->q_phone ?: '0000000000',
                  'email' => $this->q_email ?: $this->q_valueidenti . '@adlatere.ec',
                  'notes' => $this->q_notes ?: 'Registro rápido desde Facturación'
              ]);

              if($customer) {
                  $this->customer_id = $customer->id;
                  $this->customerSelected = $customer->businame;
                  $this->noty('Cliente registrado y seleccionado');
                  $this->dispatchBrowserEvent('close-customer-modal');
                  $this->showCreateCustomer = false;
                  $this->resetQuickCustomer();
                  $this->searchCustomer = '';
              }
          } catch (\Exception $e) {
              \Log::error("[QUICK_CUSTOMER_ERROR] " . $e->getMessage());
              $this->noty("Error al guardar: " . $e->getMessage(), 'noty', 'error');
          }
      }

      public function searchManualProduct(Product $product)
      {
          //dd($id);
          $this->add2Cart($product);
          $this->dispatchBrowserEvent('close-product-modal');
          //$this->resetUI();

      }

      public function resetUI()
      {
        // No resetear 'secuencial' ni 'claveAcceso' aquí directamente si los vamos a regenerar abajo.
        // O mejor, los reseteamos y los regeneramos inmediatamente.
        $this->reset('cash','searchCustomer','searchProduct','customer_id','changes','customerSelected','productSelected','fechaFactura',
        'showListProducts','tabProducts','tabCategories','productsList','customers','products','totalCart','itemsCart','contentCart',
        'subTotSinImpuesto','subtotalSinImpuestos','productIdSelected','totalDscto','impuestos','subtotales');
        
        // Regenerar secuencial y clave de acceso para la NUEVA venta
        $fact  = new Factura();
        $this->claveAcceso = $fact->claveAcceso();
        $this->secuencial = $fact->secuencial();

        $this->tabProducts = true;
        $this->tabCategories = false;
        $this->itemsCart = 0;
        $this->contentCart = collect();
        $this->selectedPaymentMethod = '01';
        $this->recalcularTotales();

      }


      public function recalcularTotales()
      {
          $this->subTotSinImpuesto = 0;  // Subtotal sin impuestos
          $this->totalDscto = 0;         // Total descuento
          //$this->totalCart = 0;          // Total general del carrito

          // Array dinámico para impuestos y subtotales por tipo de impuesto
          $this->impuestos = [];  // Ejemplo: ['IVA 15' => 5.00, 'ICE 3101' => 2.00]
          $this->subtotales = []; // Ejemplo: ['IVA 15' => 30.00, 'ICE 3101' => 10.00]

          $this->subtotalSinImpuestos = 0; // Total de productos sin impuestos


          // Iterar los productos del carrito
          foreach ($this->contentCart as &$producto) { // Referencia con & para modificar directamente
              $subtotalProducto = $producto['price'] * $producto['qty'];
              $this->subTotSinImpuesto += $subtotalProducto;

              // Calcular descuento si existe (como porcentaje)
              $montoDescuento = isset($producto['descuento']) ? $subtotalProducto * ($producto['descuento'] / 100) : 0;
              $this->totalDscto += $montoDescuento;

              // Base imponible después de descuento
              $baseImponible = $subtotalProducto - $montoDescuento;

              // Inicializar el total de impuestos para este producto
              $producto['total_impuesto'] = 0;

              // Si el producto no tiene impuestos, acumular en subtotal sin impuestos
              if (empty($producto['impuestos'])) {
                  $this->subtotalSinImpuestos += $baseImponible;
              }

              // Iterar sobre los impuestos asignados al producto
              foreach ($producto['impuestos'] as $tax) {
                  $nombreImpuesto = $tax['nombre'] ; // Ejemplo: IVA 15 o ICE 3101
                  $porcentaje = $tax['porcentaje'];
                  $montoImpuesto = round($baseImponible * $porcentaje / 100, 2);

                  // Acumular montos de impuestos
                  $this->impuestos[$nombreImpuesto] = ($this->impuestos[$nombreImpuesto] ?? 0) + $montoImpuesto;

                  // Acumular base imponible por tipo de impuesto
                  $this->subtotales[$nombreImpuesto] = ($this->subtotales[$nombreImpuesto] ?? 0) + $baseImponible;




                  // Sumar al total de impuestos del producto

                  $producto['total_impuesto'] += $montoImpuesto;
              }
          }

          // Calcular el total del carrito: subtotal - descuentos + impuestos totales
          $this->totalCart = round(
              $this->subTotSinImpuesto - $this->totalDscto + array_sum($this->impuestos),
              3
          );

      }


      // guardar venta
       public function storeSale($print = false)
       {
        $empresa = app(\App\Services\EmpresaConfiguracionService::class)->empresa();
        if (!$empresa['ok']) {
            $this->dispatchBrowserEvent('noty', ['msg' => \App\Services\EmpresaConfiguracionService::MENSAJE_INCOMPLETA, 'type' => 'error', 'action' => '']);
            return;
        }

        $certificado = app(\App\Services\CertificadoFacturacionService::class)->estado();
        if (!$certificado['ok']) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'No se puede facturar sin un certificado válido. ' . $certificado['message'], 'type' => 'error', 'action' => '']);
            return;
        }

        Log::info('Inicio storeSale en Facturas', ['tenant' => function_exists('tenant') ? tenant('id') : 'local', 'user' => Auth::id()]);

        if ($this->getItemsCart() <= 0) {
            $this->noty('AGREGA PRODUCTOS A LA VENTA', 'noty', 'error');
            $this->dispatchBrowserEvent('sale-error'); // Close spinner
            return;
        }

        // VALIDACIÓN DE LÍMITE POR PLAN (solo cuando hay multitenancy; en local se omite)
        if (function_exists('tenant')) {
            $tenant = tenant();
            $limit = $tenant->getInvoiceLimit();
            // Nota: getCurrentCycleInvoiceCount() ya filtra solo las facturas AUTORIZADAS (numeroAutorizacion != null).
            // Por lo tanto, se bloquea la emisión si ya ha alcanzado su cupo de facturas válidas.
            if ($limit !== null && $tenant->getCurrentCycleInvoiceCount() >= $limit) {
                $this->noty("Has alcanzado el límite de facturas de tu plan contratado ({$limit}). Realiza un nuevo pago para renovar.", 'noty', 'error');
                $this->dispatchBrowserEvent('sale-error');
                return;
            }
        }

        DB::beginTransaction();
        try
        {
            if ($this->customer_id) {
                $customer = Customer::find($this->customer_id);
            } else {
                $customer = Customer::where('businame', 'consumidor final')->first();
                // Fallback flexible
                if (!$customer) {
                     $customer = Customer::where('businame', 'like', 'Consumidor Final')->first();
                }
            }

            if (!$customer) {
                Log::error('Cliente no encontrado en storeSale');
                $this->noty('Error: No se encontró el cliente (Consumidor Final). Ejecute demo:reset', 'noty', 'error');
                $this->dispatchBrowserEvent('sale-error');
                DB::rollback();
                return;
            }

            $this->customer_id = $customer->id;

            // VALIDACIÓN SRI: Límite $50 Consumidor Final (Manual v2.32, Sección 9.10)
            // "Si el valor de la factura es mayor a 50 USD se deberá especificar obligatoriamente los datos del adquirente."
            if ($customer->valueidenti === '9999999999999' && $this->totalCart > 50) {
                 $this->noty('BLOQUEADO: Ventas a Consumidor Final no pueden superar los $50 USD. Ingrese los datos del cliente (Normativa SRI).', 'noty', 'error');
                 $this->dispatchBrowserEvent('sale-error');
                 DB::rollback();
                 return;
            }

            //$customer =  Customer::find($this->customer_id); // Redundant found above
            $tipo = $customer->typeidenti;
            $tipeIDenti = $tipo === 'ruc'
                ? '04'
                : (($tipo === '06' || $tipo === 'pasaporte') ? '06' : '05');

            // F1: un abono se factura una sola vez (anti doble-facturación)
            if ($this->pago_juicio_id) {
                $pagoPrevio = \App\Models\PagosJuicio::find($this->pago_juicio_id);
                if (!$pagoPrevio || $pagoPrevio->estado !== 'Aprobado' || $pagoPrevio->factura_id) {
                    $this->noty('BLOQUEADO: el abono ya fue facturado, fue anulado o no existe.', 'noty', 'error');
                    $this->dispatchBrowserEvent('sale-error');
                    DB::rollback();
                    return;
                }
            }

            $factura  =  Factura::create([
                'secuencial' => $this->secuencial,
                'codDoc' => '01',
                'claveAcceso' =>   $this->claveAcceso,
                'customer_id' =>  $this->customer_id,
                'user_id' => Auth()->user()->id,
                'subtotal' => $this->subTotSinImpuesto,
                'descuento' => $this->totalDscto,
                // 'descuento' => $this->totalDscto, // Removed duplicate
                'total' => $this->totalCart,
                'formaPago' => $this->selectedPaymentMethod
            ]);

            Log::info('Factura creada en DB', ['id' => $factura->id]);

            if ($factura) {
                $items =  $this->getContentCart();
                
                 // Optimización N+1: Cargar todos los productos de una vez
                 $productIds = collect($items)->pluck('id');
                 $productsToUpdate = Product::whereIn('id', $productIds)->get()->keyBy('id');

                foreach($items  as $item)
                {
                    DetalleFactura::create([
                        'factura_id' => $factura->id,
                        'product_id' => $item->id,
                        'cantidad' => $item->qty,
                        'descripcion' => $item->name,
                        'precioUnitario' => $item->price,
                        'descuento' =>$item->descuento,
                        'total' =>$item->price * $item->qty
                    ]);

                     // Actualizar stock
                     if(isset($productsToUpdate[$item->id])) {
                         $product = $productsToUpdate[$item->id];
                         if ($product->es_servicio == 0){
                            $product->stock = $product->stock - $item->qty;
                            $product->save();
                         }
                     }

                     foreach($item['impuestos'] as $tax)
                     {
                        FacturaImpuesto::create([
                            'factura_id' => $factura->id,
                            'nombre_impuesto' => $tax['nombre'],
                            'codigo_impuesto' => $tax['codigo'],
                            'codigo_porcentaje' => $tax['codigo_porcentaje'],
                            'base_imponible' => ($item['price'] * $item['qty']) * (1 - ($item['descuento'] ?? 0) / 100),
                            'valor_impuesto' => round((($item['price'] * $item['qty']) * (1 - ($item['descuento'] ?? 0) / 100)) * ($tax['porcentaje'] / 100), 2),
                     ]);
                     }
                }
            }

            DB::commit();
            Log::info('Transacción DB commiteada');

            // VINCULAR FACTURA AL PAGO DE JUICIOS (si viene desde módulo de juicios)
            if ($this->pago_juicio_id) {
                $pagoJuicio = \App\Models\PagosJuicio::find($this->pago_juicio_id);
                if ($pagoJuicio) {
                    $pagoJuicio->factura_id = $factura->id;
                    $pagoJuicio->save();
                    Log::info('Pago de juicio vinculado a factura', ['pago_id' => $this->pago_juicio_id, 'factura_id' => $factura->id]);
                }
                $this->pago_juicio_id = null;
            }

            // PROCESO DE FACTURACIÓN ELECTRÓNICA
            try {
                // SALVAGUARDA ELIMINADA: EL MODO DEMO YA NO EXISTE

                    $xmlService = app(XmlGeneratorService::class);
                    $signatureService = app(SignatureService::class);
                    $sriService = app(SriSoapService::class);

                    // 1. Generar XML
                    $xmlFile = $xmlService->generate(
                        $factura->id,
                        $tipeIDenti,
                        $customer->businame,
                        $customer->valueidenti,
                        $customer->address,
                        $this->subTotSinImpuesto,
                        $this->totalDscto,
                        $this->totalCart,
                        $this->getContentCart(),
                        $this->secuencial,
                        $this->claveAcceso,
                        $factura->impuestos->toArray(), 
                        $factura->empresa(),
                        $factura->created_at->format('d/m/Y'),
                        $factura->formaPago
                    );

                    // 2. Firmar XML
                    $signedXmlObj = $signatureService->firmarFactura($xmlFile, $factura->id, $factura->empresa());

                    // 3. Enviar al SRI
                    $sriService->enviarAlSri($signedXmlObj, $factura->id);

                    // 4. Autorizar (Se puede agregar un pequeño delay si es necesario)
                    // sleep(1); 
                    $authResponse = $sriService->consultarAutorizacion($signedXmlObj, $factura->id);

                    if (isset($authResponse['estado']) && $authResponse['estado'] == 'AUTORIZADO') {
                        $factura->fechaAutorizacion = Carbon::now();
                        $factura->numeroAutorizacion = $authResponse['numeroAutorizacion'];
                        $factura->save();

                        // F2: si esta factura nació de una consulta, marcarla facturada (autorizada real)
                        $conFac = \App\Models\Consulta::where('factura_id', $factura->id)->first();
                        if ($conFac && $conFac->estado_pago !== 'facturada') {
                            $conFac->estado_pago = 'facturada';
                            $conFac->save();
                        }

                        // Vincular factura a la consulta de origen (flujo carrito visible desde consultas)
                        if ($this->consulta_id) {
                            $conCart = \App\Models\Consulta::find($this->consulta_id);
                            if ($conCart && !$conCart->factura_id) {
                                $conCart->factura_id = $factura->id;
                                $conCart->estado_pago = 'facturada';
                                $conCart->save();
                                Log::info('Consulta vinculada a factura', ['consulta_id' => $this->consulta_id, 'factura_id' => $factura->id]);
                            }
                            $this->consulta_id = null;
                        }

                        // F2: si es NOTA DE CRÉDITO autorizada, anular los abonos de la factura original
                        // (el dinero se devolvió: no puede seguir sumando al saldo como cobrado)
                        if ($factura->codDoc === '04' && $factura->factura_modificada_id) {
                            $abonosNC = \App\Models\PagosJuicio::where('factura_id', $factura->factura_modificada_id)
                                ->where('estado', 'Aprobado')->get();
                            foreach ($abonosNC as $ab) {
                                $ab->estado = 'Anulado';
                                $ab->save();
                                $finJ = $ab->finanza ? $ab->finanza->juicio_id : null;
                                if ($finJ) {
                                    \App\Models\JuicioHistorialEstado::create([
                                        'juicio_id' => $finJ,
                                        'user_id' => auth()->id(),
                                        'estado_procesal_id' => \App\Models\Juicio::find($finJ)->estado_procesal_id ?? null,
                                        'tipo_movimiento' => 'pago_anulado',
                                        'referencia_tipo' => 'PagosJuicio',
                                        'referencia_id' => $ab->id,
                                        'descripcion' => 'Abono anulado por nota de crédito #' . $factura->secuencial,
                                    ]);
                                }
                            }
                            if ($abonosNC->count() > 0) {
                                Log::info('Abonos anulados por NC', ['nc_id' => $factura->id, 'count' => $abonosNC->count()]);
                            }
                        }
                        
                        // Enviar correo
                        try {
                            $pdfController = new PdfController();
                            $pdfController->generatePdf($factura, false);
                            SendInvoiceEmail::dispatchSync($factura);
                        } catch (\Exception $e) {
                            Log::error('Error enviando correo factura: ' . $e->getMessage());
                        }

                        $this->noty('FACTURA AUTORIZADA POR EL SRI');
                    } else {
                        $estado = $authResponse['estado'] ?? 'DESCONOCIDO';
                        $this->noty('Factura enviada pero NO AUTORIZADA aún. Estado: ' . $estado, 'noty', 'warning');
                    }

            } catch (\Exception $e) {
                // Loguear error pero no revertir la venta, ya que ya se cobró. 
                Log::error('Error en SRI/Demo Logic: ' . $e->getMessage());
                $this->noty('Error en facturación electrónica: '. $e->getMessage(), 'noty', 'error');
                $this->dispatchBrowserEvent('sale-error');
            }

        }
        catch (\Throwable $e) {
            DB::rollback();
            Log::error('Error fatal en storeSale: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);
            $this->noty('Error al guardar la venta: ' . $e->getMessage(), 'noty', 'error');
            $this->dispatchBrowserEvent('sale-error');
            return;
        }

        $this->clearCart();
        $this->resetUI();
        
        // Si la factura fue autorizada, abrir PDF en nueva pestaña
        try {
            if (isset($authResponse['estado']) && $authResponse['estado'] == 'AUTORIZADO') {
                 $url =  route('descargar-pdf', ['factura'=>$factura->id]);
                 $this->dispatchBrowserEvent('open-pdf', ['url' => $url]);
            } else {
                 $this->noty('Venta registrada. Factura pendiente de autorización.', 'noty', 'info');
                 $this->dispatchBrowserEvent('sale-error'); // Hide spinner
            }
        } catch (\Exception $e) {
             Log::error('Error generando URL de PDF: ' . $e->getMessage());
             $this->noty('Venta registrada, pero error al abrir PDF: ' . $e->getMessage(), 'noty', 'warning');
             $this->dispatchBrowserEvent('sale-error');
        }

        $this->emit('refreshReprocesarCount');
      }


      public function cancelSale()
      {
        $this->clearCart();
        $this->resetUI();
        $this->noty('VENTA CANCELADA');
      }
      
      public function handleError($th) // Helper if needed, but sticking to inline for now
      {
          $this->noty('Error: ' . $th->getMessage(), 'noty', 'error');
           $this->dispatchBrowserEvent('sale-error');
      }



}
