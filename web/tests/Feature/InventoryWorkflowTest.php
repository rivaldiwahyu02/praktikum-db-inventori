<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InventoryWorkflowTest extends TestCase
{
    public function test_masuk_draft_posts_once_and_updates_only_available_balance(): void
    {
        [$item, $actor] = $this->seedItem('kg', '10.000');
        $payload = $this->transactionPayload('IN-1', 'MASUK', $item, '5.250');
        $this->postJson('/api/transactions', $payload)->assertCreated();
        $this->assertEquals(10, (float) DB::table('barang')->where('id_barang', $item)->value('stok_tersedia'));
        $id = DB::table('transaksi')->where('nomor_transaksi', 'IN-1')->value('id_transaksi');
        $this->postJson("/api/transactions/{$id}/post")->assertOk();
        $this->assertEquals(15.25, (float) DB::table('barang')->where('id_barang', $item)->value('stok_tersedia'));
        $this->postJson("/api/transactions/{$id}/post")->assertOk();
        $this->assertEquals(15.25, (float) DB::table('barang')->where('id_barang', $item)->value('stok_tersedia'));
        $this->assertDatabaseHas('barang', ['id_barang' => $item, 'stok_ditambahkan' => 0]);
        $this->assertDatabaseHas('transaksi', ['id_transaksi' => $id, 'posted_by' => $actor->id_user]);
    }

    public function test_keluar_aggregates_repeated_lines_and_rolls_back_if_total_is_insufficient(): void
    {
        [$item] = $this->seedItem('kg', '5.000');
        $payload = $this->transactionPayload('OUT-1', 'KELUAR', $item, '3.000');
        $payload['details'][] = ['id_barang' => $item, 'jumlah' => '3.000'];
        $this->postJson('/api/transactions', $payload)->assertCreated();
        $id = DB::table('transaksi')->where('nomor_transaksi', 'OUT-1')->value('id_transaksi');
        $this->postJson("/api/transactions/{$id}/post")->assertUnprocessable();
        $this->assertEquals(5, (float) DB::table('barang')->where('id_barang', $item)->value('stok_tersedia'));
        $this->assertDatabaseHas('transaksi', ['id_transaksi' => $id, 'status_posting' => 'DRAFT']);
    }

    public function test_same_number_and_same_payload_is_idempotent_but_different_payload_conflicts(): void
    {
        [$item] = $this->seedItem('kg', '4.000');
        $payload = $this->transactionPayload('IDEM-1', 'MASUK', $item, '1.000');
        $this->postJson('/api/transactions', $payload)->assertCreated();
        $this->postJson('/api/transactions', $payload)->assertCreated();
        $this->assertDatabaseCount('transaksi', 1);
        $payload['details'][0]['jumlah'] = '2.000';
        $this->postJson('/api/transactions', $payload)->assertStatus(409);
        $this->assertDatabaseCount('transaksi', 1);
    }

    public function test_stocktake_cutoff_and_zero_delta_are_handled_without_double_count(): void
    {
        [$item] = $this->seedItem('kg', '10.000');
        $id = $this->submitStocktake('SO-1', 'Hitung', [$item => '10.000']);
        $this->postJson("/api/transactions/{$id}/post")->assertOk();
        $this->assertEquals(10, (float) DB::table('barang')->where('id_barang', $item)->value('stok_tersedia'));
        $this->assertDatabaseCount('detail_transaksi', 0);
        $this->assertDatabaseHas('stock_opname_detail', ['id_transaksi' => $id, 'id_detail_transaksi' => null]);

        $this->postJson('/api/stocktakes/start', ['nomor_transaksi' => 'SO-2', 'alasan' => 'Hitung ulang', 'id_barang' => [$item]])->assertCreated();
        $id2 = DB::table('transaksi')->where('nomor_transaksi', 'SO-2')->value('id_transaksi');
        $this->putJson("/api/stocktakes/{$id2}/counts", ['details' => [['id_barang' => $item, 'jumlah_fisik' => '8.500']]])->assertOk();
        DB::table('barang')->where('id_barang', $item)->update(['stok_tersedia' => '9.000']);
        $this->postJson("/api/transactions/{$id2}/post")->assertUnprocessable();
        $this->assertEquals(9, (float) DB::table('barang')->where('id_barang', $item)->value('stok_tersedia'));
    }

    public function test_stocktake_negative_adjustment_records_delta_and_physical_zero_is_allowed(): void
    {
        [$item] = $this->seedItem('kg', '10.000');
        $id = $this->submitStocktake('SO-NEG', 'Selisih', [$item => '8.500']);
        $this->postJson("/api/transactions/{$id}/post")->assertOk();
        $this->assertEquals(8.5, (float) DB::table('barang')->where('id_barang', $item)->value('stok_tersedia'));
        $this->assertDatabaseHas('detail_transaksi', ['id_transaksi' => $id, 'jumlah' => '1.500', 'arah_stok' => 'KURANG']);

        [$zeroItem] = $this->seedItem('pcs', '2.000', 'ITEM-2');
        $zeroId = $this->submitStocktake('SO-ZERO', 'Habis', [$zeroItem => '0']);
        $this->postJson("/api/transactions/{$zeroId}/post")->assertOk();
        $this->assertEquals(0, (float) DB::table('barang')->where('id_barang', $zeroItem)->value('stok_tersedia'));

        [$positiveItem] = $this->seedItem('pcs', '0.000', 'ITEM-3');
        $positiveId = $this->submitStocktake('SO-POS', 'Koreksi positif', [$positiveItem => '3']);
        $this->postJson("/api/transactions/{$positiveId}/post")->assertOk();
        $this->assertEquals(3, (float) DB::table('barang')->where('id_barang', $positiveItem)->value('stok_tersedia'));
        $this->assertDatabaseHas('detail_transaksi', ['id_transaksi' => $positiveId, 'jumlah' => '3.000', 'arah_stok' => 'TAMBAH']);
    }

    public function test_user_return_only_restocks_eligible_goods_and_respects_origin_limit(): void
    {
        [$item] = $this->seedItem('kg', '20.000');
        $out = $this->transactionPayload('OUT-RET', 'KELUAR', $item, '10.000');
        $this->postJson('/api/transactions', $out)->assertCreated();
        $outId = DB::table('transaksi')->where('nomor_transaksi', 'OUT-RET')->value('id_transaksi');
        $this->postJson("/api/transactions/{$outId}/post")->assertOk();
        $sourceDetail = DB::table('detail_transaksi')->where('id_transaksi', $outId)->value('id_detail');

        $return = $this->transactionPayload('RET-MIXED', 'RETUR_DARI_PENGGUNA', $item, '2.000');
        $return['id_transaksi_asal'] = $outId;
        $return['alasan'] = 'Retur untuk pemeriksaan';
        $return['details'][0]['id_detail_asal'] = $sourceDetail;
        $return['details'][0]['kondisi_barang'] = 'LAYAK';
        $return['details'][] = ['id_barang' => $item, 'jumlah' => '2.000', 'id_detail_asal' => $sourceDetail, 'kondisi_barang' => 'RUSAK'];
        $this->postJson('/api/transactions', $return)->assertCreated();
        $returnId = DB::table('transaksi')->where('nomor_transaksi', 'RET-MIXED')->value('id_transaksi');
        $this->postJson("/api/transactions/{$returnId}/post")->assertOk();
        $this->assertEquals(12, (float) DB::table('barang')->where('id_barang', $item)->value('stok_tersedia'));
        $this->assertDatabaseHas('detail_transaksi', ['id_transaksi' => $returnId, 'kondisi_barang' => 'RUSAK', 'arah_stok' => null]);

        $over = $this->transactionPayload('RET-OVER', 'RETUR_DARI_PENGGUNA', $item, '7.000');
        $over['id_transaksi_asal'] = $outId;
        $over['alasan'] = 'Melebihi';
        $over['details'][0]['id_detail_asal'] = $sourceDetail;
        $over['details'][0]['kondisi_barang'] = 'LAYAK';
        $this->postJson('/api/transactions', $over)->assertUnprocessable();
    }

    public function test_partial_compensation_reverses_source_direction_once(): void
    {
        [$item] = $this->seedItem('kg', '20.000');
        $out = $this->transactionPayload('OUT-COMP', 'KELUAR', $item, '10.000');
        $this->postJson('/api/transactions', $out)->assertCreated();
        $outId = DB::table('transaksi')->where('nomor_transaksi', 'OUT-COMP')->value('id_transaksi');
        $this->postJson("/api/transactions/{$outId}/post")->assertOk();
        $sourceDetail = DB::table('detail_transaksi')->where('id_transaksi', $outId)->value('id_detail');
        $comp = $this->transactionPayload('COMP-1', 'KOMPENSASI', $item, '2.000');
        $comp['id_transaksi_asal'] = $outId;
        $comp['alasan'] = 'Koreksi sebagian';
        $comp['details'][0]['id_detail_asal'] = $sourceDetail;
        $this->postJson('/api/transactions', $comp)->assertCreated();
        $compId = DB::table('transaksi')->where('nomor_transaksi', 'COMP-1')->value('id_transaksi');
        $this->postJson("/api/transactions/{$compId}/post")->assertOk();
        $this->assertEquals(12, (float) DB::table('barang')->where('id_barang', $item)->value('stok_tersedia'));
        $this->assertDatabaseHas('detail_transaksi', ['id_transaksi' => $compId, 'arah_stok' => 'TAMBAH']);
    }

    public function test_supplier_return_and_masuk_compensation_decrease_stock_with_origin_refs(): void
    {
        [$item] = $this->seedItem('kg', '0.000');
        $in = $this->transactionPayload('IN-ORIGIN', 'MASUK', $item, '20.000');
        $this->postJson('/api/transactions', $in)->assertCreated();
        $inId = DB::table('transaksi')->where('nomor_transaksi', 'IN-ORIGIN')->value('id_transaksi');
        $this->postJson("/api/transactions/{$inId}/post")->assertOk();
        $originDetail = DB::table('detail_transaksi')->where('id_transaksi', $inId)->value('id_detail');

        foreach ([['SUP-RET', 'RETUR_KE_PEMASOK', '3.000'], ['IN-COMP', 'KOMPENSASI', '2.000']] as [$number, $type, $quantity]) {
            $correction = $this->transactionPayload($number, $type, $item, $quantity);
            $correction['id_transaksi_asal'] = $inId;
            $correction['alasan'] = 'Koreksi penerimaan';
            $correction['details'][0]['id_detail_asal'] = $originDetail;
            $this->postJson('/api/transactions', $correction)->assertCreated();
            $correctionId = DB::table('transaksi')->where('nomor_transaksi', $number)->value('id_transaksi');
            $this->postJson("/api/transactions/{$correctionId}/post")->assertOk();
        }
        $this->assertEquals(15, (float) DB::table('barang')->where('id_barang', $item)->value('stok_tersedia'));
    }

    public function test_posting_fails_closed_if_required_target_audit_schema_is_missing(): void
    {
        [$item] = $this->seedItem('kg', '10.000');
        Schema::drop('audit_transaksi');
        $this->postJson('/api/transactions', $this->transactionPayload('GATE-1', 'MASUK', $item, '1.000'))
            ->assertServiceUnavailable();
        $this->assertDatabaseMissing('transaksi', ['nomor_transaksi' => 'GATE-1']);
        $this->assertEquals(10, (float) DB::table('barang')->where('id_barang', $item)->value('stok_tersedia'));
    }

    public function test_posting_fails_closed_if_a_stock_trigger_is_present(): void
    {
        [$item] = $this->seedItem('kg', '10.000');
        DB::statement("CREATE TRIGGER legacy_stock_writer BEFORE INSERT ON detail_transaksi BEGIN UPDATE barang SET stok_tersedia = stok_tersedia + 1 WHERE id_barang = NEW.id_barang; END");
        $this->postJson('/api/transactions', $this->transactionPayload('TRIGGER-GATE', 'MASUK', $item, '1.000'))
            ->assertServiceUnavailable();
        $this->assertDatabaseMissing('transaksi', ['nomor_transaksi' => 'TRIGGER-GATE']);
        $this->assertEquals(10, (float) DB::table('barang')->where('id_barang', $item)->value('stok_tersedia'));
    }

    public function test_discrete_units_reject_fractional_quantities_and_unconfigured_units(): void
    {
        [$item] = $this->seedItem('pcs', '5.000');
        $this->postJson('/api/transactions', $this->transactionPayload('PCS-FRACTION', 'KELUAR', $item, '1.500'))
            ->assertUnprocessable()->assertJsonValidationErrors(['jumlah']);
        [$unknownItem] = $this->seedItem('gallon', '5.000', 'ITEM-UNKNOWN');
        $this->postJson('/api/transactions', $this->transactionPayload('UNIT-UNKNOWN', 'MASUK', $unknownItem, '1'))
            ->assertUnprocessable()->assertJsonValidationErrors(['satuan']);
        $this->assertDatabaseCount('transaksi', 0);
    }

    public function test_reconciliation_is_read_only_and_reports_ledger_differences(): void
    {
        [$item] = $this->seedItem('kg', '10.000');
        foreach ([['REC-IN', 'MASUK', '5.000'], ['REC-OUT', 'KELUAR', '3.000']] as [$number, $type, $quantity]) {
            $this->postJson('/api/transactions', $this->transactionPayload($number, $type, $item, $quantity))->assertCreated();
            $id = DB::table('transaksi')->where('nomor_transaksi', $number)->value('id_transaksi');
            $this->postJson("/api/transactions/{$id}/post")->assertOk();
        }
        $before = DB::table('barang')->where('id_barang', $item)->value('stok_tersedia');
        $this->getJson('/api/stock/reconciliation')->assertOk()
            ->assertJsonPath('jumlah_selisih', 0)
            ->assertJsonPath('data.0.saldo_ledger_dibandingkan', '12.000');
        $this->assertEquals((float) $before, (float) DB::table('barang')->where('id_barang', $item)->value('stok_tersedia'));
        DB::table('barang')->where('id_barang', $item)->update(['stok_tersedia' => '11.000']);
        $this->getJson('/api/stock/reconciliation')->assertOk()->assertJsonPath('jumlah_selisih', 1);
    }

    public function test_master_delete_is_blocked_when_referenced_and_stock_fields_are_prohibited(): void
    {
        [$item] = $this->seedItem('kg', '10.000');
        $userId = DB::table('pengguna')->where('username', 'admin')->value('id_user');
        $transactionId = DB::table('transaksi')->insertGetId([
            'nomor_transaksi' => 'HISTORY-1', 'tanggal' => now(), 'jenis' => 'MASUK', 'id_user' => $userId,
            'status_posting' => 'POSTED', 'posted_at' => now(), 'posted_by' => $userId, 'payload_hash' => str_repeat('a', 64),
        ], 'id_transaksi');
        DB::table('detail_transaksi')->insert(['id_transaksi' => $transactionId, 'id_barang' => $item, 'jumlah' => '1.000', 'arah_stok' => 'TAMBAH']);
        $this->deleteJson('/api/items/'.$item)->assertUnprocessable();
        $category = DB::table('barang')->where('id_barang', $item)->value('id_kategori');
        $this->deleteJson('/api/categories/'.$category)->assertUnprocessable();
        $this->putJson('/api/items/'.$item, ['stok_tersedia' => 999])->assertUnprocessable();
    }

    private function seedItem(string $unit, string $stock, string $code = 'ITEM-1'): array
    {
        $this->loginAs('ADMIN');
        $category = DB::table('kategori')->insertGetId(['nama_kategori' => 'Kategori '.$code, 'jenis_bahan' => 'PRIMER', 'satuan_basis' => $unit], 'id_kategori');
        $item = DB::table('barang')->insertGetId([
            'kode_barang' => $code, 'nama_barang' => 'Barang '.$code, 'satuan' => $unit, 'id_kategori' => $category,
            'harga' => '1.00', 'stok_awal' => $stock, 'stok_ditambahkan' => '0.000', 'stok_tersedia' => $stock, 'stok_minimum' => '0.000',
        ], 'id_barang');
        return [$item, Pengguna::query()->where('username', 'admin')->firstOrFail()];
    }

    private function transactionPayload(string $number, string $type, int $item, string $quantity): array
    {
        return ['nomor_transaksi' => $number, 'jenis' => $type, 'details' => [['id_barang' => $item, 'jumlah' => $quantity]]];
    }

    private function submitStocktake(string $number, string $reason, array $counts): int
    {
        $items = array_map('intval', array_keys($counts));
        $this->postJson('/api/stocktakes/start', [
            'nomor_transaksi' => $number, 'alasan' => $reason, 'id_barang' => $items,
        ])->assertCreated();
        $id = (int) DB::table('transaksi')->where('nomor_transaksi', $number)->value('id_transaksi');
        $details = [];
        foreach ($counts as $itemId => $physical) $details[] = ['id_barang' => (int) $itemId, 'jumlah_fisik' => (string) $physical];
        $this->putJson("/api/stocktakes/{$id}/counts", ['details' => $details])->assertOk();
        return $id;
    }

    private function loginAs(string $role): void
    {
        if (auth()->check()) return;
        DB::table('pengguna')->insert([
            'nama_lengkap' => $role, 'username' => strtolower($role), 'role' => $role,
            'password_hash' => Hash::make('Correct-Password-123!'), 'status_akun' => 'AKTIF',
        ]);
        $this->postJson('/api/auth/login', ['username' => strtolower($role), 'password' => 'Correct-Password-123!'])->assertOk();
    }
}
