public function up(): void
{
    Schema::create('users', function (Blueprint $table) {
        // NIK sebagai Primary Key (String)
        $table->string('nik', 20)->primary();
        
        $table->string('nama');
        $table->string('email')->unique();
        $table->string('password');
        
        // Enum Role & Departemen
        $table->enum('role', ['Staff', 'Manager', 'HRD'])->default('Staff');
        $table->enum('departemen', ['HRD', 'Keuangan', 'Produksi', 'Pemasaran']);
        
        $table->date('tglMasuk');
        $table->string('no_hp', 15)->nullable();
        $table->text('alamat')->nullable();
        
        // Self-referencing FK (Atasan)
        // nullOnDelete agar jika atasan dihapus, bawahan tidak ikut terhapus
        $table->string('manager_nik', 20)->nullable();
        $table->foreign('manager_nik')->references('nik')->on('users')->nullOnDelete();
        
        $table->rememberToken();
        $table->timestamps();
    });
}