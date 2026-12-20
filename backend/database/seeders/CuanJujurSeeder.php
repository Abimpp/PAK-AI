<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CuanJujurSeeder extends Seeder
{
    public function run(): void // data fiktif
    {
        $ids = [];
        foreach ([['Ayam','gram',38],['Cabai rawit','gram',60],['Cabai keriting','gram',40],['Beras','gram',14],['Minyak','ml',18]] as [$n,$u,$p]) {
            $ids[$n] = DB::table('cj_ingredients')->insertGetId(['name'=>$n,'unit'=>$u,'unit_price'=>$p]);
        }
        $menu = DB::table('cj_menus')->insertGetId(['name'=>'Ayam geprek','price'=>18000,'packaging'=>1000,'target_margin'=>0.30]);
        foreach (['Ayam'=>120,'Cabai rawit'=>25,'Beras'=>100,'Minyak'=>30] as $n=>$q) {
            DB::table('cj_recipe_items')->insert(['menu_id'=>$menu,'ingredient_id'=>$ids[$n],'qty'=>$q]);
        }
        DB::table('cj_alternatives')->insert(['ingredient_id'=>$ids['Cabai rawit'],'substitute_id'=>$ids['Cabai keriting']]);
    }
}
