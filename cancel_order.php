<?php
require_once 'config.php';
require_login();
if($_SERVER['REQUEST_METHOD']!=='POST')redirect('orders.php');
verify_csrf();

$id=(int)($_POST['id']??0);$uid=(int)user()['id'];
if($id<=0){flash('error','Invalid order.');redirect('orders.php');}
$conn->begin_transaction();
try{
    $q=$conn->prepare('SELECT * FROM orders WHERE id=? AND user_id=? FOR UPDATE');$q->bind_param('ii',$id,$uid);$q->execute();$order=$q->get_result()->fetch_assoc();
    if(!$order)throw new RuntimeException('Order not found.');
    if($order['order_status']!=='Pending Approval')throw new RuntimeException('This order can no longer be cancelled because fulfillment has already started.');
    if($order['payment_method']==='GCash' && $order['payment_status']==='Paid')throw new RuntimeException('This GCash order has already been paid. Please contact the shop for any cancellation or refund request.');
    $new='Cancelled by Customer';
    $u=$conn->prepare('UPDATE orders SET order_status=? WHERE id=? AND user_id=? AND order_status=\'Pending Approval\'');$u->bind_param('sii',$new,$id,$uid);$u->execute();
    if($u->affected_rows!==1)throw new RuntimeException('The order changed before it could be cancelled.');
    $title='Order cancelled';$message='Your order '.$order['order_no'].' was cancelled. Because it was still awaiting approval, no inventory was deducted.';$link='order.php?id='.$id;
    $n=$conn->prepare('INSERT INTO notifications(user_id,title,message,link) VALUES(?,?,?,?)');$n->bind_param('isss',$uid,$title,$message,$link);$n->execute();
    $conn->commit();flash('success','Order cancelled. No stock was deducted.');
}catch(Throwable $e){$conn->rollback();flash('error',$e->getMessage());}
redirect('order.php?id='.$id);
