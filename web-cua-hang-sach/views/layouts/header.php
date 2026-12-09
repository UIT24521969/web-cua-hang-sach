<form action="index.php" method="GET" style="display: flex; align-items: center; margin: 0;">
    <input type="hidden" name="action" value="home">
    <input 
        type="text" 
        name="keyword" 
        value="<?php echo htmlspecialchars($_GET['keyword'] ?? ''); ?>" 
        placeholder="Book Search/ISBN..." 
        style="padding: 8px 14px; border: none; border-radius: 6px 0 0 6px; outline: none; font-size: 14px; width: 210px; color: #0f172a;"
    >
    <button 
        type="submit" 
        style="background: #0284c7; color: #fff; border: none; padding: 8px 14px; border-radius: 0 6px 6px 0; cursor: pointer; display: flex; align-items: center; justify-content: center;"
    >
        🔍
    </button>
</form>