// Theme-only cart shipping integration: reuse original plugin HTML via Woo cart data.
const assert=require('node:assert/strict');
const {setup,snapshot,tick}=require('./cart-race.cjs');

function makeSetup() {
  const x=setup((ctx,nodes)=>{
    nodes['#sf-cart-count']={textContent:'',hidden:true};
    nodes['#sf-cart-progress']={innerHTML:'',hidden:true};
    // The plugin's front-end JavaScript must NOT be needed in this cart.
    ctx.window.CodelaFsbHtml=undefined;
  });
  return x;
}
function themeCart(quantity,html) {
  const data=snapshot(quantity);
  data.extensions={'codela-storefront-shipping':{html}};
  return data;
}
async function load(x,data) {
  const pending=x.controller.refresh();
  await tick();
  x.answer(0,data);
  await pending;
}
(async()=>{
  {
    const x=makeSetup();
    await load(x,themeCart(1,'<div class="cdl-fsb cdl-fsb--cart"><div class="cdl-fsb-text">Ücretsiz kargo için ₺4.250 daha ekleyin.</div><div class="cdl-fsb-track"><span class="cdl-fsb-fill" style="width:15%"></span></div></div>'));
    assert.equal(x.nodes['#sf-cart-progress'].hidden,false,'Enabled module HTML becomes visible');
    assert.match(x.nodes['#sf-cart-progress'].innerHTML,/₺4.250/,'Plugin-owned message reaches the cart intact');
    assert.equal(x.nodes['#sf-cart-count'].textContent,'Items in cart: 1');
    assert.equal(x.nodes['#sf-cart-count'].hidden,false);
    assert.equal(x.requests.length,1,'No second cart request for shipping progress');
  }
  {
    const x=makeSetup();
    await load(x,themeCart(1,''));
    assert.equal(x.nodes['#sf-cart-progress'].hidden,true,'Disabled or inapplicable module stays hidden');
  }
  {
    const x=makeSetup();
    await load(x,themeCart(0,'<div class="cdl-fsb">stale HTML</div>'));
    assert.equal(x.nodes['#sf-cart-progress'].hidden,true,'Empty cart ignores any stale progress markup');
    assert.equal(x.nodes['#sf-cart-count'].hidden,true,'Empty cart has no item count');
  }
  {
    const x=makeSetup();
    await load(x,snapshot(1));
    assert.equal(x.nodes['#sf-cart-progress'].hidden,true,'Without plugin, no progress markup appears');
  }
  {
    const box={hidden:true,replaceChildren(...children){this.children=children;}};
    const x=setup((ctx,nodes)=>{
      nodes['#sf-cart-savings']=box;
      ctx.document.createElement=tag=>({tag,append(...children){this.children=children;}});
    });
    const data=snapshot(2);
    data.extensions={'codela-basket-rules':{name:'3 al 2 öde · A & B',message:'1 ürün daha ekle'}};
    await load(x,data);
    assert.equal(box.hidden,false,'Show the one-away offer in the existing savings area');
    assert.equal(box.children.length,1);
    assert.deepEqual(box.children[0].children.map(node=>node.textContent),['3 al 2 öde · A & B','1 ürün daha ekle']);
    assert.equal(x.requests.length,1,'Do not fetch the rule separately');
    const next=snapshot(3);
    next.coupons=[{code:'3 al 2 öde',totals:{total_discount:'100'}}];
    const pending=x.controller.refresh();await tick();x.answer(1,next);await pending;
    assert.equal(box.children.length,1);
    assert.equal(box.children[0].children[1].textContent,'−100','Savings replace the reminder');
    const empty={...snapshot(0),extensions:data.extensions};
    const clear=x.controller.refresh();await tick();x.answer(2,empty);await clear;
    assert.equal(box.hidden,true,'Ignore stale suggestions in an empty basket');
  }
  console.log('Theme-owned free-shipping cart integration contracts passed');
})().catch(error=>{console.error(error);process.exitCode=1;});
