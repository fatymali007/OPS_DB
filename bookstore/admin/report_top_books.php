<?php
// da el access check : admin bs y2dr yst3ml el report_top_books page 
$rel_path = '../';
require '../includes/auth.php';
auth_role('admin', $rel_path);
require '../includes/db.php';
include '../includes/header.php';

// de akenaha filter w 3la hasab el category el tkhtarha htbdl el ? sign f el WHERE gowa el sql
$categories = ['Science', 'Art', 'Religion', 'History', 'Geography'];
$category = $_GET['category'] ?? '';
$result = null;

// el sql de btakhod category as input w troh tgeb el top 3 books(aktr 3 books etba3t) fe el category de 
// book feha kol el kotb , w sale_item feha el quantity el etba3t , f hn3mlhom join
// WHERE htseb bs el category el ekhtrto mn el dropdown menu
// GROUP BY htkhly kol ketab fe row lwahdo, w hykon fe column esmo copies_sold btgeb el total copies etba3t mn el ktab da
// ORDER BY de htgeb aktr kotob etba3t f awl , w LIMIT htkhtar tbyn awl 3 kotob bs

if ($category != '') {
    $sql = "SELECT Book.isbn, Book.title, SUM(Sale_Item.quantity) AS copies_sold
            FROM Book
            JOIN Sale_Item ON Sale_Item.isbn = Book.isbn
            WHERE Book.category = ?
            GROUP BY Book.isbn, Book.title
            ORDER BY copies_sold DESC, Book.title
            LIMIT 3";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $category);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
}
?>



<h2>Top 3 Selling Books in a Category</h2>


<!-- de el dropdown menu el feha el 5 accepted categories w bkhtar wahda mnhom -->

<form method="get">
    <select name="category">
        <?php foreach ($categories as $option) { ?>
            <option value="<?= $option ?>" <?= $option == $category ? 'selected' : '' ?>><?= $option ?></option>
        <?php } ?>
    </select>
    <button type="submit">Show</button>
</form>



<!-- da el table el hahot fe el output el hyrg3ly mn el query, w hahot fe rank counter byzed b 1 m3 kol row-->

<?php if ($result !== null) { ?>
    <?php if (mysqli_num_rows($result) == 0) { ?>
        <p>No sales found for this category.</p>
    <?php } else { ?>
        <table border="1" cellpadding="6">
            <tr>
                <th>Rank</th>
                <th>ISBN</th>
                <th>Title</th>
                <th>Copies Sold</th>
            </tr>
            <?php $rank = 1; ?>
            <?php while ($row = mysqli_fetch_assoc($result)) { ?>
                <tr>
                    <td><?= $rank++ ?></td>
                    <td><?= htmlspecialchars($row['isbn']) ?></td>
                    <td><?= htmlspecialchars($row['title']) ?></td>
                    <td><?= htmlspecialchars($row['copies_sold']) ?></td>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>
<?php } ?>