document.addEventListener("DOMContentLoaded", () => {
    const searchInput = document.getElementById("searchInput");
    const filterSelect = document.getElementById("filterSelect");
    const recordList = document.getElementById("recordList");
  
    // 🚀 DBから記録を取得して表示
    fetch("record_data.php")
      .then((res) => res.json())
      .then((data) => {
        window.allRecords = data; // 全件グローバル保存
        renderRecords(data);
      })
      .catch((error) => {
        console.error("記録データの取得に失敗しました:", error);
      });
  
    // 🛠 表示レンダリング関数
    function renderRecords(records) {
      recordList.innerHTML = "";
  
      if (records.length === 0) {
        recordList.innerHTML = "<p>該当する記録はありません。</p>";
        return;
      }
  
      records.forEach((record) => {
        const card = document.createElement("div");
        card.className = "record-card";
        card.innerHTML = `
          <h3>${record.date}：${record.destination}</h3>
          <p>出発地：${record.departure}</p>
          <p>経由地：${record.waypoints}</p>
          <p>総距離：${record.total_distance}km</p>
          <p>満足度：${"★".repeat(record.satisfaction)}</p>
          <p>備考：${record.memo}</p>
        `;
        recordList.appendChild(card);
      });
    }
  
    // 🔍 検索バー
    searchInput.addEventListener("input", () => {
      const keyword = searchInput.value.toLowerCase();
      const filtered = window.allRecords.filter((r) =>
        r.destination.toLowerCase().includes(keyword)
      );
      renderRecords(filtered);
    });
  
    // 🎯 フィルター（満足度）
    filterSelect.addEventListener("change", () => {
      const level = parseInt(filterSelect.value);
      const filtered = window.allRecords.filter(
        (r) => r.satisfaction >= level
      );
      renderRecords(filtered);
    });
  });
  // 🔄 フィルター解除ボタン処理
document.getElementById("clearFilter").addEventListener("click", () => {
    document.getElementById("searchInput").value = "";
    document.getElementById("filterSelect").value = "";
    renderRecords(window.allRecords); // 全件再表示
  });
  