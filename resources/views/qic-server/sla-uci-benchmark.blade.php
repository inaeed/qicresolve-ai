<section class="qic-card" aria-labelledby="sla-uci-heading">
    <h2 id="sla-uci-heading">Pembanding SLA · Data Nyata UCI</h2>
    <p>24.918 insiden IT dari 141.712 catatan ServiceNow. Ringkasan ini memakai satu catatan terakhir per insiden.</p>

    <details>
        <summary>Lihat ringkasan per prioritas</summary>
        <div class="qic-table-scroll" role="region" aria-label="Ringkasan SLA UCI per prioritas" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Prioritas</th>
                        <th scope="col">Insiden</th>
                        <th scope="col">made_sla = true</th>
                        <th scope="col">made_sla = false</th>
                        <th scope="col">Durasi valid</th>
                        <th scope="col">Median resolusi (jam)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><th scope="row">Critical</th><td>270</td><td>5</td><td>265</td><td>270</td><td>80,24</td></tr>
                    <tr><th scope="row">High</th><td>408</td><td>2</td><td>406</td><td>408</td><td>38,23</td></tr>
                    <tr><th scope="row">Moderate</th><td>23.466</td><td>15.145</td><td>8.321</td><td>22.010</td><td>21,55</td></tr>
                    <tr><th scope="row">Low</th><td>774</td><td>651</td><td>123</td><td>674</td><td>5,02</td></tr>
                </tbody>
            </table>
        </div>
        <p class="qic-small qic-muted">
            Catatan terakhir dipilih berdasarkan waktu pembaruan, jumlah perubahan, lalu urutan baris sumber.
            Durasi kalender dihitung dari <code>opened_at</code> hingga <code>resolved_at</code> untuk pasangan
            timestamp valid. Nilai <code>made_sla</code> ditampilkan sesuai dataset sumber.
            SLA complaint manufaktur pada tabel di bawah mengikuti aturan QICResolve.
        </p>
        <p class="qic-small qic-muted">
            Sumber data
            <a href="https://doi.org/10.24432/C5QW3W">Incident Management Process Enriched Event Log</a>,
            UCI Machine Learning Repository · <a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a>.
        </p>
    </details>
</section>
