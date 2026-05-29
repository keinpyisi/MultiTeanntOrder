<?php

namespace Database\Seeders\Tenant;

use App\Http\Traits\DBTraits;
use App\Models\Base\Tenant;
use App\Models\Tenant\Back\City;
use Exception;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CitySeeder extends Seeder
{
    use DBTraits;

    public static ?string $targetTenantName = null;

    public function __construct() {}

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        try {
            $this->changeDB('common');

            $query = Tenant::query();
            if (self::$targetTenantName) {
                $query->where('client_name', self::$targetTenantName);
            }
            $tenants = $query->get();

            DB::beginTransaction();
            foreach ($tenants as $tenant) {
                $this->createDataForTenant($tenant);
            }
            DB::commit();
        } catch (Exception $ex) {
            log_message('Error occurred during permission seeding: ', [
                'exception' => $ex->getMessage(),
            ]);
            DB::rollBack();
        } finally {
            $this->changeDB('common');
        }
    }

    public function createDataForTenant(Tenant $tenant)
    {
        $data = [
            [
                'city_name' => '札幌市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '函館市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '小樽市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '旭川市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '室蘭市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '釧路市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '帯広市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '北見市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '夕張市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '岩見沢市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '網走市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '留萌市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '苫小牧市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '稚内市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '美唄市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '芦別市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '江別市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '赤平市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '紋別市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '士別市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '名寄市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '三笠市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '根室市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '千歳市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '滝川市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '砂川市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '歌志内市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '深川市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '富良野市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '登別市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '恵庭市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '伊達市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '北広島市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '石狩市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '北斗市',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '当別町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '新篠津村',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '松前町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '福島町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '知内町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '木古内町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '七飯町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '鹿部町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '森町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '八雲町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '長万部町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '江差町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '上ノ国町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '厚沢部町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '乙部町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '奥尻町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '今金町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => 'せたな町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '島牧村',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '寿都町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '黒松内町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '蘭越町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => 'ニセコ町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '真狩村',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '留寿都村',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '喜茂別町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '京極町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '倶知安町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '共和町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '岩内町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '泊村',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '神恵内村',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '積丹町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '古平町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '仁木町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '余市町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '赤井川村',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '南幌町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '奈井江町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '上砂川町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '由仁町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '長沼町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '栗山町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '月形町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '浦臼町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '新十津川町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '妹背牛町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '秩父別町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '雨竜町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '北竜町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '沼田町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '鷹栖町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '東神楽町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '当麻町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '比布町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '愛別町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '上川町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '東川町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '美瑛町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '上富良野町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '中富良野町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '南富良野町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '占冠村',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '和寒町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '剣淵町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '下川町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '美深町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '音威子府村',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '中川町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '幌加内町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '増毛町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '小平町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '苫前町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '羽幌町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '初山別村',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '遠別町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '天塩町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '猿払村',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '浜頓別町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '中頓別町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '枝幸町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '豊富町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '礼文町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '利尻町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '利尻富士町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '幌延町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '美幌町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '津別町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '斜里町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '清里町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '小清水町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '訓子府町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '置戸町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '佐呂間町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '遠軽町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '湧別町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '滝上町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '興部町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '西興部村',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '雄武町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '大空町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '豊浦町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '壮瞥町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '白老町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '厚真町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '洞爺湖町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '安平町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => 'むかわ町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '日高町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '平取町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '新冠町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '浦河町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '様似町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => 'えりも町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '新ひだか町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '音更町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '士幌町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '上士幌町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '鹿追町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '新得町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '清水町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '芽室町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '中札内村',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '更別村',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '大樹町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '広尾町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '幕別町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '池田町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '豊頃町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '本別町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '足寄町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '陸別町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '浦幌町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '釧路町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '厚岸町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '浜中町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '標茶町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '弟子屈町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '鶴居村',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '白糠町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '別海町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '中標津町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '標津町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '羅臼町',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '色丹村',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '泊村',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '留夜別村',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '留別村',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '紗那村',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '蘂取村',
                'prefecture_prefecture_id' => 1,
            ],
            [
                'city_name' => '青森市',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '弘前市',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '八戸市',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '黒石市',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '五所川原市',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '十和田市',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '三沢市',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => 'むつ市',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => 'つがる市',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '平川市',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '平内町',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '今別町',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '蓬田村',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '外ヶ浜町',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '鰺ヶ沢町',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '深浦町',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '西目屋村',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '藤崎町',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '大鰐町',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '田舎館村',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '板柳町',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '鶴田町',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '中泊町',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '野辺地町',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '七戸町',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '六戸町',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '横浜町',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '東北町',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '六ヶ所村',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => 'おいらせ町',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '大間町',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '東通村',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '風間浦村',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '佐井村',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '三戸町',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '五戸町',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '田子町',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '南部町',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '階上町',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '新郷村',
                'prefecture_prefecture_id' => 2,
            ],
            [
                'city_name' => '盛岡市',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '宮古市',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '大船渡市',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '花巻市',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '北上市',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '久慈市',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '遠野市',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '一関市',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '陸前高田市',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '釜石市',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '二戸市',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '八幡平市',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '奥州市',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '滝沢市',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '雫石町',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '葛巻町',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '岩手町',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '紫波町',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '矢巾町',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '西和賀町',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '金ケ崎町',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '平泉町',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '住田町',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '大槌町',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '山田町',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '岩泉町',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '田野畑村',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '普代村',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '軽米町',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '野田村',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '九戸村',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '洋野町',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '一戸町',
                'prefecture_prefecture_id' => 3,
            ],
            [
                'city_name' => '仙台市',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '石巻市',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '塩竈市',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '気仙沼市',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '白石市',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '名取市',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '角田市',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '多賀城市',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '岩沼市',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '登米市',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '栗原市',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '東松島市',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '大崎市',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '富谷市',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '蔵王町',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '七ヶ宿町',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '大河原町',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '村田町',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '柴田町',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '川崎町',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '丸森町',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '亘理町',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '山元町',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '松島町',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '七ヶ浜町',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '利府町',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '大和町',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '大郷町',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '大衡村',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '色麻町',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '加美町',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '涌谷町',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '美里町',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '女川町',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '南三陸町',
                'prefecture_prefecture_id' => 4,
            ],
            [
                'city_name' => '秋田市',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => '能代市',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => '横手市',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => '大館市',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => '男鹿市',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => '湯沢市',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => '鹿角市',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => '由利本荘市',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => '潟上市',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => '大仙市',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => '北秋田市',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => 'にかほ市',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => '仙北市',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => '小坂町',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => '上小阿仁村',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => '藤里町',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => '三種町',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => '八峰町',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => '五城目町',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => '八郎潟町',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => '井川町',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => '大潟村',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => '美郷町',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => '羽後町',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => '東成瀬村',
                'prefecture_prefecture_id' => 5,
            ],
            [
                'city_name' => '山形市',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '米沢市',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '鶴岡市',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '酒田市',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '新庄市',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '寒河江市',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '上山市',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '村山市',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '長井市',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '天童市',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '東根市',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '尾花沢市',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '南陽市',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '山辺町',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '中山町',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '河北町',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '西川町',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '朝日町',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '大江町',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '大石田町',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '金山町',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '最上町',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '舟形町',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '真室川町',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '大蔵村',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '鮭川村',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '戸沢村',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '高畠町',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '川西町',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '小国町',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '白鷹町',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '飯豊町',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '三川町',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '庄内町',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '遊佐町',
                'prefecture_prefecture_id' => 6,
            ],
            [
                'city_name' => '福島市',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '会津若松市',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '郡山市',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => 'いわき市',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '白河市',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '須賀川市',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '喜多方市',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '相馬市',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '二本松市',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '田村市',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '南相馬市',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '伊達市',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '本宮市',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '桑折町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '国見町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '川俣町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '大玉村',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '鏡石町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '天栄村',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '下郷町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '檜枝岐村',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '只見町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '南会津町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '北塩原村',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '西会津町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '磐梯町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '猪苗代町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '会津坂下町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '湯川村',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '柳津町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '三島町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '金山町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '昭和村',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '会津美里町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '西郷村',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '泉崎村',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '中島村',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '矢吹町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '棚倉町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '矢祭町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '塙町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '鮫川村',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '石川町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '玉川村',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '平田村',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '浅川町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '古殿町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '三春町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '小野町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '広野町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '楢葉町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '富岡町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '川内村',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '大熊町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '双葉町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '浪江町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '葛尾村',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '新地町',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '飯舘村',
                'prefecture_prefecture_id' => 7,
            ],
            [
                'city_name' => '水戸市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '日立市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '土浦市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '古河市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '石岡市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '結城市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '龍ケ崎市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '下妻市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '常総市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '常陸太田市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '高萩市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '北茨城市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '笠間市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '取手市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '牛久市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => 'つくば市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => 'ひたちなか市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '鹿嶋市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '潮来市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '守谷市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '常陸大宮市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '那珂市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '筑西市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '坂東市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '稲敷市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => 'かすみがうら市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '桜川市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '神栖市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '行方市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '鉾田市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => 'つくばみらい市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '小美玉市',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '茨城町',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '大洗町',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '城里町',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '東海村',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '大子町',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '美浦村',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '阿見町',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '河内町',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '八千代町',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '五霞町',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '境町',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '利根町',
                'prefecture_prefecture_id' => 8,
            ],
            [
                'city_name' => '宇都宮市',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => '足利市',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => '栃木市',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => '佐野市',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => '鹿沼市',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => '日光市',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => '小山市',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => '真岡市',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => '大田原市',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => '矢板市',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => '那須塩原市',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => 'さくら市',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => '那須烏山市',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => '下野市',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => '上三川町',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => '益子町',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => '茂木町',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => '市貝町',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => '芳賀町',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => '壬生町',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => '野木町',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => '塩谷町',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => '高根沢町',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => '那須町',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => '那珂川町',
                'prefecture_prefecture_id' => 9,
            ],
            [
                'city_name' => '前橋市',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '高崎市',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '桐生市',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '伊勢崎市',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '太田市',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '沼田市',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '館林市',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '渋川市',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '藤岡市',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '富岡市',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '安中市',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => 'みどり市',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '榛東村',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '吉岡町',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '上野村',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '神流町',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '下仁田町',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '南牧村',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '甘楽町',
                'prefecture_prefecture_id' => 10,
            ],

            [
                'city_name' => '中之条町',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '長野原町',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '嬬恋村',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '草津町',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '高山村',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '東吾妻町',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '片品村',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '川場村',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '昭和村',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => 'みなかみ町',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '玉村町',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '板倉町',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '明和町',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '千代田町',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '大泉町',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => '邑楽町',
                'prefecture_prefecture_id' => 10,
            ],
            [
                'city_name' => 'さいたま市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '川越市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '熊谷市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '川口市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '行田市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '秩父市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '所沢市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '飯能市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '加須市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '本庄市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '東松山市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '春日部市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '狭山市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '羽生市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '鴻巣市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '深谷市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '上尾市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '草加市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '越谷市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '蕨市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '戸田市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '入間市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '朝霞市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '志木市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '和光市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '新座市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '桶川市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '久喜市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '北本市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '八潮市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '富士見市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '三郷市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '蓮田市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '坂戸市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '幸手市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '鶴ヶ島市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '日高市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '吉川市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => 'ふじみ野市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '白岡市',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '伊奈町',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '三芳町',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '毛呂山町',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '越生町',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '滑川町',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '嵐山町',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '小川町',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '川島町',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '吉見町',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '鳩山町',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => 'ときがわ町',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '横瀬町',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '皆野町',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '長瀞町',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '小鹿野町',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '東秩父村',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '美里町',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '神川町',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '上里町',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '寄居町',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '宮代町',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '杉戸町',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '松伏町',
                'prefecture_prefecture_id' => 11,
            ],
            [
                'city_name' => '千葉市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '銚子市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '市川市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '船橋市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '館山市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '木更津市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '松戸市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '野田市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '茂原市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '成田市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '佐倉市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '東金市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '旭市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '習志野市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '柏市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '勝浦市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '市原市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '流山市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '八千代市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '我孫子市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '鴨川市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '鎌ケ谷市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '君津市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '富津市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '浦安市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '四街道市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '袖ケ浦市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '八街市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '印西市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '白井市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '富里市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '南房総市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '匝瑳市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '香取市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '山武市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => 'いすみ市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '大網白里市',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '酒々井町',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '栄町',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '神崎町',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '多古町',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '東庄町',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '九十九里町',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '芝山町',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '横芝光町',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '一宮町',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '睦沢町',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '長生村',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '白子町',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '長柄町',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '長南町',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '大多喜町',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '御宿町',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '鋸南町',
                'prefecture_prefecture_id' => 12,
            ],
            [
                'city_name' => '千代田区',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '中央区',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '港区',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '新宿区',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '文京区',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '台東区',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '墨田区',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '江東区',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '品川区',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '目黒区',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '大田区',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '世田谷区',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '渋谷区',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '中野区',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '杉並区',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '豊島区',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '北区',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '荒川区',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '板橋区',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '練馬区',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '足立区',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '葛飾区',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '江戸川区',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '八王子市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '立川市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '武蔵野市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '三鷹市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '青梅市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '府中市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '昭島市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '調布市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '町田市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '小金井市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '小平市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '日野市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '東村山市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '国分寺市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '国立市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '福生市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '狛江市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '東大和市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '清瀬市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '東久留米市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '武蔵村山市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '多摩市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '稲城市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '羽村市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => 'あきる野市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '西東京市',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '瑞穂町',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '日の出町',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '檜原村',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '奥多摩町',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '大島町',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '利島村',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '新島村',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '神津島村',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '三宅村',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '御蔵島村',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '八丈町',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '青ヶ島村',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '小笠原村',
                'prefecture_prefecture_id' => 13,
            ],
            [
                'city_name' => '横浜市',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '川崎市',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '相模原市',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '横須賀市',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '平塚市',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '鎌倉市',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '藤沢市',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '小田原市',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '茅ヶ崎市',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '逗子市',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '三浦市',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '秦野市',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '厚木市',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '大和市',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '伊勢原市',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '海老名市',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '座間市',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '南足柄市',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '綾瀬市',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '葉山町',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '寒川町',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '大磯町',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '二宮町',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '中井町',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '大井町',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '松田町',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '山北町',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '開成町',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '箱根町',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '真鶴町',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '湯河原町',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '愛川町',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '清川村',
                'prefecture_prefecture_id' => 14,
            ],
            [
                'city_name' => '新潟市',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '長岡市',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '三条市',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '柏崎市',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '新発田市',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '小千谷市',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '加茂市',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '十日町市',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '見附市',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '村上市',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '燕市',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '糸魚川市',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '妙高市',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '五泉市',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '上越市',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '阿賀野市',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '佐渡市',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '魚沼市',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '南魚沼市',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '胎内市',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '聖籠町',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '弥彦村',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '田上町',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '阿賀町',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '出雲崎町',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '湯沢町',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '津南町',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '刈羽村',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '関川村',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '粟島浦村',
                'prefecture_prefecture_id' => 15,
            ],
            [
                'city_name' => '富山市',
                'prefecture_prefecture_id' => 16,
            ],
            [
                'city_name' => '高岡市',
                'prefecture_prefecture_id' => 16,
            ],
            [
                'city_name' => '魚津市',
                'prefecture_prefecture_id' => 16,
            ],
            [
                'city_name' => '氷見市',
                'prefecture_prefecture_id' => 16,
            ],
            [
                'city_name' => '滑川市',
                'prefecture_prefecture_id' => 16,
            ],
            [
                'city_name' => '黒部市',
                'prefecture_prefecture_id' => 16,
            ],
            [
                'city_name' => '砺波市',
                'prefecture_prefecture_id' => 16,
            ],
            [
                'city_name' => '小矢部市',
                'prefecture_prefecture_id' => 16,
            ],
            [
                'city_name' => '南砺市',
                'prefecture_prefecture_id' => 16,
            ],
            [
                'city_name' => '射水市',
                'prefecture_prefecture_id' => 16,
            ],
            [
                'city_name' => '舟橋村',
                'prefecture_prefecture_id' => 16,
            ],
            [
                'city_name' => '上市町',
                'prefecture_prefecture_id' => 16,
            ],
            [
                'city_name' => '立山町',
                'prefecture_prefecture_id' => 16,
            ],
            [
                'city_name' => '入善町',
                'prefecture_prefecture_id' => 16,
            ],
            [
                'city_name' => '朝日町',
                'prefecture_prefecture_id' => 16,
            ],
            [
                'city_name' => '金沢市',
                'prefecture_prefecture_id' => 17,
            ],
            [
                'city_name' => '七尾市',
                'prefecture_prefecture_id' => 17,
            ],
            [
                'city_name' => '小松市',
                'prefecture_prefecture_id' => 17,
            ],
            [
                'city_name' => '輪島市',
                'prefecture_prefecture_id' => 17,
            ],
            [
                'city_name' => '珠洲市',
                'prefecture_prefecture_id' => 17,
            ],
            [
                'city_name' => '加賀市',
                'prefecture_prefecture_id' => 17,
            ],
            [
                'city_name' => '羽咋市',
                'prefecture_prefecture_id' => 17,
            ],
            [
                'city_name' => 'かほく市',
                'prefecture_prefecture_id' => 17,
            ],
            [
                'city_name' => '白山市',
                'prefecture_prefecture_id' => 17,
            ],
            [
                'city_name' => '能美市',
                'prefecture_prefecture_id' => 17,
            ],
            [
                'city_name' => '野々市市',
                'prefecture_prefecture_id' => 17,
            ],
            [
                'city_name' => '川北町',
                'prefecture_prefecture_id' => 17,
            ],
            [
                'city_name' => '津幡町',
                'prefecture_prefecture_id' => 17,
            ],
            [
                'city_name' => '内灘町',
                'prefecture_prefecture_id' => 17,
            ],
            [
                'city_name' => '志賀町',
                'prefecture_prefecture_id' => 17,
            ],
            [
                'city_name' => '宝達志水町',
                'prefecture_prefecture_id' => 17,
            ],
            [
                'city_name' => '中能登町',
                'prefecture_prefecture_id' => 17,
            ],
            [
                'city_name' => '穴水町',
                'prefecture_prefecture_id' => 17,
            ],
            [
                'city_name' => '能登町',
                'prefecture_prefecture_id' => 17,
            ],
            [
                'city_name' => '福井市',
                'prefecture_prefecture_id' => 18,
            ],
            [
                'city_name' => '敦賀市',
                'prefecture_prefecture_id' => 18,
            ],
            [
                'city_name' => '小浜市',
                'prefecture_prefecture_id' => 18,
            ],
            [
                'city_name' => '大野市',
                'prefecture_prefecture_id' => 18,
            ],
            [
                'city_name' => '勝山市',
                'prefecture_prefecture_id' => 18,
            ],
            [
                'city_name' => '鯖江市',
                'prefecture_prefecture_id' => 18,
            ],
            [
                'city_name' => 'あわら市',
                'prefecture_prefecture_id' => 18,
            ],
            [
                'city_name' => '越前市',
                'prefecture_prefecture_id' => 18,
            ],
            [
                'city_name' => '坂井市',
                'prefecture_prefecture_id' => 18,
            ],
            [
                'city_name' => '永平寺町',
                'prefecture_prefecture_id' => 18,
            ],
            [
                'city_name' => '池田町',
                'prefecture_prefecture_id' => 18,
            ],
            [
                'city_name' => '南越前町',
                'prefecture_prefecture_id' => 18,
            ],
            [
                'city_name' => '越前町',
                'prefecture_prefecture_id' => 18,
            ],
            [
                'city_name' => '美浜町',
                'prefecture_prefecture_id' => 18,
            ],
            [
                'city_name' => '高浜町',
                'prefecture_prefecture_id' => 18,
            ],
            [
                'city_name' => 'おおい町',
                'prefecture_prefecture_id' => 18,
            ],
            [
                'city_name' => '若狭町',
                'prefecture_prefecture_id' => 18,
            ],
            [
                'city_name' => '甲府市',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '富士吉田市',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '都留市',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '山梨市',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '大月市',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '韮崎市',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '南アルプス市',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '北杜市',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '甲斐市',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '笛吹市',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '上野原市',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '甲州市',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '中央市',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '市川三郷町',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '早川町',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '身延町',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '南部町',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '富士川町',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '昭和町',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '道志村',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '西桂町',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '忍野村',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '山中湖村',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '鳴沢村',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '富士河口湖町',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '小菅村',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '丹波山村',
                'prefecture_prefecture_id' => 19,
            ],
            [
                'city_name' => '長野市',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '松本市',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '上田市',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '岡谷市',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '飯田市',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '諏訪市',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '須坂市',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '小諸市',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '伊那市',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '駒ヶ根市',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '中野市',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '大町市',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '飯山市',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '茅野市',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '塩尻市',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '佐久市',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '千曲市',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '東御市',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '安曇野市',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '小海町',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '川上村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '南牧村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '南相木村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '北相木村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '佐久穂町',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '軽井沢町',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '御代田町',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '立科町',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '青木村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '長和町',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '下諏訪町',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '富士見町',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '原村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '辰野町',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '箕輪町',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '飯島町',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '南箕輪村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '中川村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '宮田村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '松川町',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '高森町',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '阿南町',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '阿智村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '平谷村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '根羽村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '下條村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '売木村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '天龍村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '泰阜村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '喬木村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '豊丘村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '大鹿村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '上松町',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '南木曽町',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '木祖村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '王滝村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '大桑村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '木曽町',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '麻績村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '生坂村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '山形村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '朝日村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '筑北村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '池田町',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '松川村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '白馬村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '小谷村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '坂城町',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '小布施町',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '高山村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '山ノ内町',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '木島平村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '野沢温泉村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '信濃町',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '小川村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '飯綱町',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '栄村',
                'prefecture_prefecture_id' => 20,
            ],
            [
                'city_name' => '岐阜市',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '大垣市',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '高山市',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '多治見市',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '関市',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '中津川市',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '美濃市',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '瑞浪市',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '羽島市',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '恵那市',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '美濃加茂市',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '土岐市',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '各務原市',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '可児市',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '山県市',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '瑞穂市',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '飛騨市',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '本巣市',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '郡上市',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '下呂市',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '海津市',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '岐南町',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '笠松町',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '養老町',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '垂井町',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '関ケ原町',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '神戸町',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '輪之内町',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '安八町',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '揖斐川町',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '大野町',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '池田町',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '北方町',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '坂祝町',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '富加町',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '川辺町',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '七宗町',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '八百津町',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '白川町',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '東白川村',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '御嵩町',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '白川村',
                'prefecture_prefecture_id' => 21,
            ],
            [
                'city_name' => '静岡市',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '浜松市',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '沼津市',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '熱海市',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '三島市',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '富士宮市',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '伊東市',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '島田市',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '富士市',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '磐田市',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '焼津市',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '掛川市',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '藤枝市',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '御殿場市',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '袋井市',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '下田市',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '裾野市',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '湖西市',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '伊豆市',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '御前崎市',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '菊川市',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '伊豆の国市',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '牧之原市',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '東伊豆町',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '河津町',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '南伊豆町',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '松崎町',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '西伊豆町',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '函南町',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '清水町',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '長泉町',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '小山町',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '吉田町',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '川根本町',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '森町',
                'prefecture_prefecture_id' => 22,
            ],
            [
                'city_name' => '名古屋市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '豊橋市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '岡崎市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '一宮市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '瀬戸市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '半田市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '春日井市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '豊川市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '津島市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '碧南市',
                'prefecture_prefecture_id' => 23,
            ],

            [
                'city_name' => '刈谷市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '豊田市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '安城市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '西尾市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '蒲郡市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '犬山市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '常滑市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '江南市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '小牧市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '稲沢市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '新城市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '東海市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '大府市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '知多市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '知立市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '尾張旭市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '高浜市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '岩倉市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '豊明市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '日進市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '田原市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '愛西市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '清須市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '北名古屋市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '弥富市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => 'みよし市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => 'あま市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '長久手市',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '東郷町',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '豊山町',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '大口町',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '扶桑町',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '大治町',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '蟹江町',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '飛島村',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '阿久比町',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '東浦町',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '南知多町',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '美浜町',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '武豊町',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '幸田町',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '設楽町',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '東栄町',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '豊根村',
                'prefecture_prefecture_id' => 23,
            ],
            [
                'city_name' => '津市',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '四日市市',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '伊勢市',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '松阪市',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '桑名市',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '鈴鹿市',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '名張市',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '尾鷲市',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '亀山市',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '鳥羽市',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '熊野市',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => 'いなべ市',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '志摩市',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '伊賀市',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '木曽岬町',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '東員町',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '菰野町',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '朝日町',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '川越町',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '多気町',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '明和町',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '大台町',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '玉城町',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '度会町',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '大紀町',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '南伊勢町',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '紀北町',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '御浜町',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '紀宝町',
                'prefecture_prefecture_id' => 24,
            ],
            [
                'city_name' => '大津市',
                'prefecture_prefecture_id' => 25,
            ],
            [
                'city_name' => '彦根市',
                'prefecture_prefecture_id' => 25,
            ],
            [
                'city_name' => '長浜市',
                'prefecture_prefecture_id' => 25,
            ],
            [
                'city_name' => '近江八幡市',
                'prefecture_prefecture_id' => 25,
            ],
            [
                'city_name' => '草津市',
                'prefecture_prefecture_id' => 25,
            ],
            [
                'city_name' => '守山市',
                'prefecture_prefecture_id' => 25,
            ],
            [
                'city_name' => '栗東市',
                'prefecture_prefecture_id' => 25,
            ],
            [
                'city_name' => '甲賀市',
                'prefecture_prefecture_id' => 25,
            ],
            [
                'city_name' => '野洲市',
                'prefecture_prefecture_id' => 25,
            ],
            [
                'city_name' => '湖南市',
                'prefecture_prefecture_id' => 25,
            ],
            [
                'city_name' => '高島市',
                'prefecture_prefecture_id' => 25,
            ],
            [
                'city_name' => '東近江市',
                'prefecture_prefecture_id' => 25,
            ],
            [
                'city_name' => '米原市',
                'prefecture_prefecture_id' => 25,
            ],
            [
                'city_name' => '日野町',
                'prefecture_prefecture_id' => 25,
            ],
            [
                'city_name' => '竜王町',
                'prefecture_prefecture_id' => 25,
            ],
            [
                'city_name' => '愛荘町',
                'prefecture_prefecture_id' => 25,
            ],
            [
                'city_name' => '豊郷町',
                'prefecture_prefecture_id' => 25,
            ],
            [
                'city_name' => '甲良町',
                'prefecture_prefecture_id' => 25,
            ],
            [
                'city_name' => '多賀町',
                'prefecture_prefecture_id' => 25,
            ],
            [
                'city_name' => '京都市',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '福知山市',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '舞鶴市',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '綾部市',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '宇治市',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '宮津市',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '亀岡市',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '城陽市',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '向日市',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '長岡京市',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '八幡市',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '京田辺市',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '京丹後市',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '南丹市',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '木津川市',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '大山崎町',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '久御山町',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '井手町',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '宇治田原町',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '笠置町',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '和束町',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '精華町',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '南山城村',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '京丹波町',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '伊根町',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '与謝野町',
                'prefecture_prefecture_id' => 26,
            ],
            [
                'city_name' => '大阪市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '堺市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '岸和田市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '豊中市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '池田市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '吹田市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '泉大津市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '高槻市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '貝塚市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '守口市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '枚方市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '茨木市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '八尾市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '泉佐野市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '富田林市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '寝屋川市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '河内長野市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '松原市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '大東市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '和泉市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '箕面市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '柏原市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '羽曳野市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '門真市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '摂津市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '高石市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '藤井寺市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '東大阪市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '泉南市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '四條畷市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '交野市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '大阪狭山市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '阪南市',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '島本町',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '豊能町',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '能勢町',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '忠岡町',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '熊取町',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '田尻町',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '岬町',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '太子町',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '河南町',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '千早赤阪村',
                'prefecture_prefecture_id' => 27,
            ],
            [
                'city_name' => '神戸市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '姫路市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '尼崎市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '明石市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '西宮市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '洲本市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '芦屋市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '伊丹市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '相生市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '豊岡市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '加古川市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '赤穂市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '西脇市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '宝塚市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '三木市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '高砂市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '川西市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '小野市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '三田市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '加西市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '丹波篠山市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '養父市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '丹波市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '南あわじ市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '朝来市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '淡路市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '宍粟市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '加東市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => 'たつの市',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '猪名川町',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '多可町',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '稲美町',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '播磨町',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '市川町',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '福崎町',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '神河町',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '太子町',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '上郡町',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '佐用町',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '香美町',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '新温泉町',
                'prefecture_prefecture_id' => 28,
            ],
            [
                'city_name' => '奈良市',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '大和高田市',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '大和郡山市',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '天理市',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '橿原市',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '桜井市',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '五條市',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '御所市',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '生駒市',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '香芝市',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '葛城市',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '宇陀市',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '山添村',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '平群町',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '三郷町',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '斑鳩町',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '安堵町',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '川西町',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '三宅町',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '田原本町',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '曽爾村',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '御杖村',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '高取町',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '明日香村',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '上牧町',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '王寺町',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '広陵町',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '河合町',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '吉野町',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '大淀町',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '下市町',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '黒滝村',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '天川村',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '野迫川村',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '十津川村',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '下北山村',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '上北山村',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '川上村',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '東吉野村',
                'prefecture_prefecture_id' => 29,
            ],
            [
                'city_name' => '和歌山市',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '海南市',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '橋本市',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '有田市',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '御坊市',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '田辺市',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '新宮市',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '紀の川市',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '岩出市',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '紀美野町',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => 'かつらぎ町',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '九度山町',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '高野町',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '湯浅町',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '広川町',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '有田川町',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '美浜町',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '日高町',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '由良町',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '印南町',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => 'みなべ町',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '日高川町',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '白浜町',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '上富田町',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => 'すさみ町',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '那智勝浦町',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '太地町',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '古座川町',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '北山村',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '串本町',
                'prefecture_prefecture_id' => 30,
            ],
            [
                'city_name' => '鳥取市',
                'prefecture_prefecture_id' => 31,
            ],
            [
                'city_name' => '米子市',
                'prefecture_prefecture_id' => 31,
            ],
            [
                'city_name' => '倉吉市',
                'prefecture_prefecture_id' => 31,
            ],
            [
                'city_name' => '境港市',
                'prefecture_prefecture_id' => 31,
            ],
            [
                'city_name' => '岩美町',
                'prefecture_prefecture_id' => 31,
            ],
            [
                'city_name' => '若桜町',
                'prefecture_prefecture_id' => 31,
            ],
            [
                'city_name' => '智頭町',
                'prefecture_prefecture_id' => 31,
            ],
            [
                'city_name' => '八頭町',
                'prefecture_prefecture_id' => 31,
            ],
            [
                'city_name' => '三朝町',
                'prefecture_prefecture_id' => 31,
            ],
            [
                'city_name' => '湯梨浜町',
                'prefecture_prefecture_id' => 31,
            ],
            [
                'city_name' => '琴浦町',
                'prefecture_prefecture_id' => 31,
            ],
            [
                'city_name' => '北栄町',
                'prefecture_prefecture_id' => 31,
            ],
            [
                'city_name' => '日吉津村',
                'prefecture_prefecture_id' => 31,
            ],
            [
                'city_name' => '大山町',
                'prefecture_prefecture_id' => 31,
            ],
            [
                'city_name' => '南部町',
                'prefecture_prefecture_id' => 31,
            ],
            [
                'city_name' => '伯耆町',
                'prefecture_prefecture_id' => 31,
            ],
            [
                'city_name' => '日南町',
                'prefecture_prefecture_id' => 31,
            ],
            [
                'city_name' => '日野町',
                'prefecture_prefecture_id' => 31,
            ],
            [
                'city_name' => '江府町',
                'prefecture_prefecture_id' => 31,
            ],
            [
                'city_name' => '松江市',
                'prefecture_prefecture_id' => 32,
            ],
            [
                'city_name' => '浜田市',
                'prefecture_prefecture_id' => 32,
            ],
            [
                'city_name' => '出雲市',
                'prefecture_prefecture_id' => 32,
            ],
            [
                'city_name' => '益田市',
                'prefecture_prefecture_id' => 32,
            ],
            [
                'city_name' => '大田市',
                'prefecture_prefecture_id' => 32,
            ],
            [
                'city_name' => '安来市',
                'prefecture_prefecture_id' => 32,
            ],
            [
                'city_name' => '江津市',
                'prefecture_prefecture_id' => 32,
            ],
            [
                'city_name' => '雲南市',
                'prefecture_prefecture_id' => 32,
            ],
            [
                'city_name' => '奥出雲町',
                'prefecture_prefecture_id' => 32,
            ],
            [
                'city_name' => '飯南町',
                'prefecture_prefecture_id' => 32,
            ],
            [
                'city_name' => '川本町',
                'prefecture_prefecture_id' => 32,
            ],
            [
                'city_name' => '美郷町',
                'prefecture_prefecture_id' => 32,
            ],
            [
                'city_name' => '邑南町',
                'prefecture_prefecture_id' => 32,
            ],
            [
                'city_name' => '津和野町',
                'prefecture_prefecture_id' => 32,
            ],
            [
                'city_name' => '吉賀町',
                'prefecture_prefecture_id' => 32,
            ],
            [
                'city_name' => '海士町',
                'prefecture_prefecture_id' => 32,
            ],
            [
                'city_name' => '西ノ島町',
                'prefecture_prefecture_id' => 32,
            ],
            [
                'city_name' => '知夫村',
                'prefecture_prefecture_id' => 32,
            ],
            [
                'city_name' => '隠岐の島町',
                'prefecture_prefecture_id' => 32,
            ],
            [
                'city_name' => '岡山市',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '倉敷市',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '津山市',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '玉野市',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '笠岡市',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '井原市',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '総社市',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '高梁市',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '新見市',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '備前市',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '瀬戸内市',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '赤磐市',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '真庭市',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '美作市',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '浅口市',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '和気町',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '早島町',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '里庄町',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '矢掛町',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '新庄村',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '鏡野町',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '勝央町',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '奈義町',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '西粟倉村',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '久米南町',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '美咲町',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '吉備中央町',
                'prefecture_prefecture_id' => 33,
            ],
            [
                'city_name' => '広島市',
                'prefecture_prefecture_id' => 34,
            ],
            [
                'city_name' => '呉市',
                'prefecture_prefecture_id' => 34,
            ],
            [
                'city_name' => '竹原市',
                'prefecture_prefecture_id' => 34,
            ],
            [
                'city_name' => '三原市',
                'prefecture_prefecture_id' => 34,
            ],
            [
                'city_name' => '尾道市',
                'prefecture_prefecture_id' => 34,
            ],
            [
                'city_name' => '福山市',
                'prefecture_prefecture_id' => 34,
            ],
            [
                'city_name' => '府中市',
                'prefecture_prefecture_id' => 34,
            ],
            [
                'city_name' => '三次市',
                'prefecture_prefecture_id' => 34,
            ],
            [
                'city_name' => '庄原市',
                'prefecture_prefecture_id' => 34,
            ],
            [
                'city_name' => '大竹市',
                'prefecture_prefecture_id' => 34,
            ],
            [
                'city_name' => '東広島市',
                'prefecture_prefecture_id' => 34,
            ],
            [
                'city_name' => '廿日市市',
                'prefecture_prefecture_id' => 34,
            ],
            [
                'city_name' => '安芸高田市',
                'prefecture_prefecture_id' => 34,
            ],
            [
                'city_name' => '江田島市',
                'prefecture_prefecture_id' => 34,
            ],
            [
                'city_name' => '府中町',
                'prefecture_prefecture_id' => 34,
            ],
            [
                'city_name' => '海田町',
                'prefecture_prefecture_id' => 34,
            ],
            [
                'city_name' => '熊野町',
                'prefecture_prefecture_id' => 34,
            ],
            [
                'city_name' => '坂町',
                'prefecture_prefecture_id' => 34,
            ],
            [
                'city_name' => '安芸太田町',
                'prefecture_prefecture_id' => 34,
            ],
            [
                'city_name' => '北広島町',
                'prefecture_prefecture_id' => 34,
            ],
            [
                'city_name' => '大崎上島町',
                'prefecture_prefecture_id' => 34,
            ],
            [
                'city_name' => '世羅町',
                'prefecture_prefecture_id' => 34,
            ],
            [
                'city_name' => '神石高原町',
                'prefecture_prefecture_id' => 34,
            ],
            [
                'city_name' => '下関市',
                'prefecture_prefecture_id' => 35,
            ],
            [
                'city_name' => '宇部市',
                'prefecture_prefecture_id' => 35,
            ],
            [
                'city_name' => '山口市',
                'prefecture_prefecture_id' => 35,
            ],
            [
                'city_name' => '萩市',
                'prefecture_prefecture_id' => 35,
            ],
            [
                'city_name' => '防府市',
                'prefecture_prefecture_id' => 35,
            ],
            [
                'city_name' => '下松市',
                'prefecture_prefecture_id' => 35,
            ],
            [
                'city_name' => '岩国市',
                'prefecture_prefecture_id' => 35,
            ],
            [
                'city_name' => '光市',
                'prefecture_prefecture_id' => 35,
            ],
            [
                'city_name' => '長門市',
                'prefecture_prefecture_id' => 35,
            ],
            [
                'city_name' => '柳井市',
                'prefecture_prefecture_id' => 35,
            ],
            [
                'city_name' => '美祢市',
                'prefecture_prefecture_id' => 35,
            ],
            [
                'city_name' => '周南市',
                'prefecture_prefecture_id' => 35,
            ],
            [
                'city_name' => '山陽小野田市',
                'prefecture_prefecture_id' => 35,
            ],
            [
                'city_name' => '周防大島町',
                'prefecture_prefecture_id' => 35,
            ],
            [
                'city_name' => '和木町',
                'prefecture_prefecture_id' => 35,
            ],
            [
                'city_name' => '上関町',
                'prefecture_prefecture_id' => 35,
            ],
            [
                'city_name' => '田布施町',
                'prefecture_prefecture_id' => 35,
            ],
            [
                'city_name' => '平生町',
                'prefecture_prefecture_id' => 35,
            ],
            [
                'city_name' => '阿武町',
                'prefecture_prefecture_id' => 35,
            ],
            [
                'city_name' => '徳島市',
                'prefecture_prefecture_id' => 36,
            ],
            [
                'city_name' => '鳴門市',
                'prefecture_prefecture_id' => 36,
            ],
            [
                'city_name' => '小松島市',
                'prefecture_prefecture_id' => 36,
            ],
            [
                'city_name' => '阿南市',
                'prefecture_prefecture_id' => 36,
            ],
            [
                'city_name' => '吉野川市',
                'prefecture_prefecture_id' => 36,
            ],
            [
                'city_name' => '阿波市',
                'prefecture_prefecture_id' => 36,
            ],
            [
                'city_name' => '美馬市',
                'prefecture_prefecture_id' => 36,
            ],
            [
                'city_name' => '三好市',
                'prefecture_prefecture_id' => 36,
            ],
            [
                'city_name' => '勝浦町',
                'prefecture_prefecture_id' => 36,
            ],
            [
                'city_name' => '上勝町',
                'prefecture_prefecture_id' => 36,
            ],
            [
                'city_name' => '佐那河内村',
                'prefecture_prefecture_id' => 36,
            ],
            [
                'city_name' => '石井町',
                'prefecture_prefecture_id' => 36,
            ],
            [
                'city_name' => '神山町',
                'prefecture_prefecture_id' => 36,
            ],
            [
                'city_name' => '那賀町',
                'prefecture_prefecture_id' => 36,
            ],
            [
                'city_name' => '牟岐町',
                'prefecture_prefecture_id' => 36,
            ],
            [
                'city_name' => '美波町',
                'prefecture_prefecture_id' => 36,
            ],
            [
                'city_name' => '海陽町',
                'prefecture_prefecture_id' => 36,
            ],
            [
                'city_name' => '松茂町',
                'prefecture_prefecture_id' => 36,
            ],
            [
                'city_name' => '北島町',
                'prefecture_prefecture_id' => 36,
            ],
            [
                'city_name' => '藍住町',
                'prefecture_prefecture_id' => 36,
            ],
            [
                'city_name' => '板野町',
                'prefecture_prefecture_id' => 36,
            ],
            [
                'city_name' => '上板町',
                'prefecture_prefecture_id' => 36,
            ],
            [
                'city_name' => 'つるぎ町',
                'prefecture_prefecture_id' => 36,
            ],
            [
                'city_name' => '東みよし町',
                'prefecture_prefecture_id' => 36,
            ],
            [
                'city_name' => '高松市',
                'prefecture_prefecture_id' => 37,
            ],
            [
                'city_name' => '丸亀市',
                'prefecture_prefecture_id' => 37,
            ],
            [
                'city_name' => '坂出市',
                'prefecture_prefecture_id' => 37,
            ],
            [
                'city_name' => '善通寺市',
                'prefecture_prefecture_id' => 37,
            ],
            [
                'city_name' => '観音寺市',
                'prefecture_prefecture_id' => 37,
            ],
            [
                'city_name' => 'さぬき市',
                'prefecture_prefecture_id' => 37,
            ],
            [
                'city_name' => '東かがわ市',
                'prefecture_prefecture_id' => 37,
            ],
            [
                'city_name' => '三豊市',
                'prefecture_prefecture_id' => 37,
            ],
            [
                'city_name' => '土庄町',
                'prefecture_prefecture_id' => 37,
            ],
            [
                'city_name' => '小豆島町',
                'prefecture_prefecture_id' => 37,
            ],
            [
                'city_name' => '三木町',
                'prefecture_prefecture_id' => 37,
            ],
            [
                'city_name' => '直島町',
                'prefecture_prefecture_id' => 37,
            ],
            [
                'city_name' => '宇多津町',
                'prefecture_prefecture_id' => 37,
            ],
            [
                'city_name' => '綾川町',
                'prefecture_prefecture_id' => 37,
            ],
            [
                'city_name' => '琴平町',
                'prefecture_prefecture_id' => 37,
            ],
            [
                'city_name' => '多度津町',
                'prefecture_prefecture_id' => 37,
            ],
            [
                'city_name' => 'まんのう町',
                'prefecture_prefecture_id' => 37,
            ],
            [
                'city_name' => '松山市',
                'prefecture_prefecture_id' => 38,
            ],
            [
                'city_name' => '今治市',
                'prefecture_prefecture_id' => 38,
            ],
            [
                'city_name' => '宇和島市',
                'prefecture_prefecture_id' => 38,
            ],
            [
                'city_name' => '八幡浜市',
                'prefecture_prefecture_id' => 38,
            ],
            [
                'city_name' => '新居浜市',
                'prefecture_prefecture_id' => 38,
            ],
            [
                'city_name' => '西条市',
                'prefecture_prefecture_id' => 38,
            ],
            [
                'city_name' => '大洲市',
                'prefecture_prefecture_id' => 38,
            ],
            [
                'city_name' => '伊予市',
                'prefecture_prefecture_id' => 38,
            ],
            [
                'city_name' => '四国中央市',
                'prefecture_prefecture_id' => 38,
            ],
            [
                'city_name' => '西予市',
                'prefecture_prefecture_id' => 38,
            ],
            [
                'city_name' => '東温市',
                'prefecture_prefecture_id' => 38,
            ],
            [
                'city_name' => '上島町',
                'prefecture_prefecture_id' => 38,
            ],
            [
                'city_name' => '久万高原町',
                'prefecture_prefecture_id' => 38,
            ],
            [
                'city_name' => '松前町',
                'prefecture_prefecture_id' => 38,
            ],
            [
                'city_name' => '砥部町',
                'prefecture_prefecture_id' => 38,
            ],
            [
                'city_name' => '内子町',
                'prefecture_prefecture_id' => 38,
            ],
            [
                'city_name' => '伊方町',
                'prefecture_prefecture_id' => 38,
            ],
            [
                'city_name' => '松野町',
                'prefecture_prefecture_id' => 38,
            ],
            [
                'city_name' => '鬼北町',
                'prefecture_prefecture_id' => 38,
            ],
            [
                'city_name' => '愛南町',
                'prefecture_prefecture_id' => 38,
            ],
            [
                'city_name' => '高知市',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '室戸市',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '安芸市',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '南国市',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '土佐市',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '須崎市',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '宿毛市',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '土佐清水市',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '四万十市',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '香南市',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '香美市',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '東洋町',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '奈半利町',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '田野町',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '安田町',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '北川村',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '馬路村',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '芸西村',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '本山町',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '大豊町',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '土佐町',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '大川村',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => 'いの町',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '仁淀川町',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '中土佐町',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '佐川町',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '越知町',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '梼原町',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '日高村',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '津野町',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '四万十町',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '大月町',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '三原村',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '黒潮町',
                'prefecture_prefecture_id' => 39,
            ],
            [
                'city_name' => '北九州市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '福岡市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '大牟田市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '久留米市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '直方市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '飯塚市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '田川市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '柳川市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '八女市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '筑後市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '大川市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '行橋市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '豊前市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '中間市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '小郡市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '筑紫野市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '春日市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '大野城市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '宗像市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '太宰府市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '古賀市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '福津市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => 'うきは市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '宮若市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '嘉麻市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '朝倉市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => 'みやま市',
                'prefecture_prefecture_id' => 40,
            ],

            [
                'city_name' => '糸島市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '那珂川市',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '宇美町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '篠栗町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '志免町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '須恵町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '新宮町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '久山町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '粕屋町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '芦屋町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '水巻町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '岡垣町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '遠賀町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '小竹町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '鞍手町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '桂川町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '筑前町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '東峰村',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '大刀洗町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '大木町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '広川町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '香春町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '添田町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '糸田町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '川崎町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '大任町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '赤村',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '福智町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '苅田町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => 'みやこ町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '吉富町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '上毛町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '築上町',
                'prefecture_prefecture_id' => 40,
            ],
            [
                'city_name' => '佐賀市',
                'prefecture_prefecture_id' => 41,
            ],
            [
                'city_name' => '唐津市',
                'prefecture_prefecture_id' => 41,
            ],
            [
                'city_name' => '鳥栖市',
                'prefecture_prefecture_id' => 41,
            ],
            [
                'city_name' => '多久市',
                'prefecture_prefecture_id' => 41,
            ],
            [
                'city_name' => '伊万里市',
                'prefecture_prefecture_id' => 41,
            ],
            [
                'city_name' => '武雄市',
                'prefecture_prefecture_id' => 41,
            ],
            [
                'city_name' => '鹿島市',
                'prefecture_prefecture_id' => 41,
            ],
            [
                'city_name' => '小城市',
                'prefecture_prefecture_id' => 41,
            ],
            [
                'city_name' => '嬉野市',
                'prefecture_prefecture_id' => 41,
            ],
            [
                'city_name' => '神埼市',
                'prefecture_prefecture_id' => 41,
            ],
            [
                'city_name' => '吉野ヶ里町',
                'prefecture_prefecture_id' => 41,
            ],
            [
                'city_name' => '基山町',
                'prefecture_prefecture_id' => 41,
            ],
            [
                'city_name' => '上峰町',
                'prefecture_prefecture_id' => 41,
            ],
            [
                'city_name' => 'みやき町',
                'prefecture_prefecture_id' => 41,
            ],
            [
                'city_name' => '玄海町',
                'prefecture_prefecture_id' => 41,
            ],
            [
                'city_name' => '有田町',
                'prefecture_prefecture_id' => 41,
            ],
            [
                'city_name' => '大町町',
                'prefecture_prefecture_id' => 41,
            ],
            [
                'city_name' => '江北町',
                'prefecture_prefecture_id' => 41,
            ],
            [
                'city_name' => '白石町',
                'prefecture_prefecture_id' => 41,
            ],
            [
                'city_name' => '太良町',
                'prefecture_prefecture_id' => 41,
            ],
            [
                'city_name' => '長崎市',
                'prefecture_prefecture_id' => 42,
            ],
            [
                'city_name' => '佐世保市',
                'prefecture_prefecture_id' => 42,
            ],
            [
                'city_name' => '島原市',
                'prefecture_prefecture_id' => 42,
            ],
            [
                'city_name' => '諫早市',
                'prefecture_prefecture_id' => 42,
            ],
            [
                'city_name' => '大村市',
                'prefecture_prefecture_id' => 42,
            ],
            [
                'city_name' => '平戸市',
                'prefecture_prefecture_id' => 42,
            ],
            [
                'city_name' => '松浦市',
                'prefecture_prefecture_id' => 42,
            ],
            [
                'city_name' => '対馬市',
                'prefecture_prefecture_id' => 42,
            ],
            [
                'city_name' => '壱岐市',
                'prefecture_prefecture_id' => 42,
            ],
            [
                'city_name' => '五島市',
                'prefecture_prefecture_id' => 42,
            ],
            [
                'city_name' => '西海市',
                'prefecture_prefecture_id' => 42,
            ],
            [
                'city_name' => '雲仙市',
                'prefecture_prefecture_id' => 42,
            ],
            [
                'city_name' => '南島原市',
                'prefecture_prefecture_id' => 42,
            ],
            [
                'city_name' => '長与町',
                'prefecture_prefecture_id' => 42,
            ],
            [
                'city_name' => '時津町',
                'prefecture_prefecture_id' => 42,
            ],
            [
                'city_name' => '東彼杵町',
                'prefecture_prefecture_id' => 42,
            ],
            [
                'city_name' => '川棚町',
                'prefecture_prefecture_id' => 42,
            ],
            [
                'city_name' => '波佐見町',
                'prefecture_prefecture_id' => 42,
            ],
            [
                'city_name' => '小値賀町',
                'prefecture_prefecture_id' => 42,
            ],
            [
                'city_name' => '佐々町',
                'prefecture_prefecture_id' => 42,
            ],
            [
                'city_name' => '新上五島町',
                'prefecture_prefecture_id' => 42,
            ],
            [
                'city_name' => '熊本市',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '八代市',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '人吉市',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '荒尾市',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '水俣市',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '玉名市',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '山鹿市',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '菊池市',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '宇土市',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '上天草市',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '宇城市',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '阿蘇市',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '天草市',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '合志市',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '美里町',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '玉東町',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '南関町',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '長洲町',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '和水町',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '大津町',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '菊陽町',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '南小国町',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '小国町',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '産山村',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '高森町',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '西原村',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '南阿蘇村',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '御船町',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '嘉島町',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '益城町',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '甲佐町',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '山都町',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '氷川町',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '芦北町',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '津奈木町',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '錦町',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '多良木町',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '湯前町',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '水上村',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '相良村',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '五木村',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '山江村',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '球磨村',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => 'あさぎり町',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '苓北町',
                'prefecture_prefecture_id' => 43,
            ],
            [
                'city_name' => '大分市',
                'prefecture_prefecture_id' => 44,
            ],
            [
                'city_name' => '別府市',
                'prefecture_prefecture_id' => 44,
            ],
            [
                'city_name' => '中津市',
                'prefecture_prefecture_id' => 44,
            ],
            [
                'city_name' => '日田市',
                'prefecture_prefecture_id' => 44,
            ],
            [
                'city_name' => '佐伯市',
                'prefecture_prefecture_id' => 44,
            ],
            [
                'city_name' => '臼杵市',
                'prefecture_prefecture_id' => 44,
            ],
            [
                'city_name' => '津久見市',
                'prefecture_prefecture_id' => 44,
            ],
            [
                'city_name' => '竹田市',
                'prefecture_prefecture_id' => 44,
            ],
            [
                'city_name' => '豊後高田市',
                'prefecture_prefecture_id' => 44,
            ],
            [
                'city_name' => '杵築市',
                'prefecture_prefecture_id' => 44,
            ],
            [
                'city_name' => '宇佐市',
                'prefecture_prefecture_id' => 44,
            ],
            [
                'city_name' => '豊後大野市',
                'prefecture_prefecture_id' => 44,
            ],
            [
                'city_name' => '由布市',
                'prefecture_prefecture_id' => 44,
            ],
            [
                'city_name' => '国東市',
                'prefecture_prefecture_id' => 44,
            ],
            [
                'city_name' => '姫島村',
                'prefecture_prefecture_id' => 44,
            ],
            [
                'city_name' => '日出町',
                'prefecture_prefecture_id' => 44,
            ],
            [
                'city_name' => '九重町',
                'prefecture_prefecture_id' => 44,
            ],
            [
                'city_name' => '玖珠町',
                'prefecture_prefecture_id' => 44,
            ],
            [
                'city_name' => '宮崎市',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '都城市',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '延岡市',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '日南市',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '小林市',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '日向市',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '串間市',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '西都市',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => 'えびの市',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '三股町',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '高原町',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '国富町',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '綾町',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '高鍋町',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '新富町',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '西米良村',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '木城町',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '川南町',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '都農町',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '門川町',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '諸塚村',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '椎葉村',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '美郷町',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '高千穂町',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '日之影町',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '五ヶ瀬町',
                'prefecture_prefecture_id' => 45,
            ],
            [
                'city_name' => '鹿児島市',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '鹿屋市',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '枕崎市',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '阿久根市',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '出水市',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '指宿市',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '西之表市',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '垂水市',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '薩摩川内市',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '日置市',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '曽於市',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '霧島市',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => 'いちき串木野市',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '南さつま市',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '志布志市',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '奄美市',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '南九州市',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '伊佐市',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '姶良市',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '三島村',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '十島村',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => 'さつま町',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '長島町',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '湧水町',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '大崎町',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '東串良町',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '錦江町',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '南大隅町',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '肝付町',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '中種子町',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '南種子町',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '屋久島町',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '大和村',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '宇検村',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '瀬戸内町',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '龍郷町',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '喜界町',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '徳之島町',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '天城町',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '伊仙町',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '和泊町',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '知名町',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '与論町',
                'prefecture_prefecture_id' => 46,
            ],
            [
                'city_name' => '那覇市',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '宜野湾市',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '石垣市',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '浦添市',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '名護市',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '糸満市',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '沖縄市',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '豊見城市',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => 'うるま市',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '宮古島市',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '南城市',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '国頭村',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '大宜味村',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '東村',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '今帰仁村',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '本部町',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '恩納村',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '宜野座村',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '金武町',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '伊江村',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '読谷村',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '嘉手納町',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '北谷町',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '北中城村',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '中城村',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '西原町',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '与那原町',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '南風原町',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '渡嘉敷村',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '座間味村',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '粟国村',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '渡名喜村',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '南大東村',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '北大東村',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '伊平屋村',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '伊是名村',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '久米島町',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '八重瀬町',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '多良間村',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '竹富町',
                'prefecture_prefecture_id' => 47,
            ],
            [
                'city_name' => '与那国町',
                'prefecture_prefecture_id' => 47,
            ],
        ];
        $this->createCitiesForTenant($tenant, $data);
    }

    public function createCitiesForTenant(Tenant $tenant, iterable $rows = []): void
    {
        // Switch to the tenant schema/DB
        $this->changeDB($tenant->database);

        // Max throughput tips
        DB::connection()->disableQueryLog(); // big memory saver for batch inserts
        $chunkSize = 1000; // tune 500–2000 as needed

        DB::transaction(function () use ($rows, $chunkSize) {
            $buffer = [];

            foreach ($rows as $r) {
                // Keep payload minimal for speed (assumes DB defaults for del_flag/timestamps)
                $buffer[] = [
                    'city_name' => $r['city_name'],
                    'prefecture_prefecture_id' => (int) $r['prefecture_prefecture_id'],
                ];

                if (count($buffer) === $chunkSize) {
                    City::query()->insert($buffer); // fast, no model events
                    $buffer = [];
                }
            }

            if (! empty($buffer)) {
                City::query()->insert($buffer);
            }
        }, 1); // retry once if deadlock
    }
}
