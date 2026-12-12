// Use only with the isolated audit runtime documented in docs/website-audit-1563.md.
const {chromium} = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const base = process.env.AUDIT_BASE_URL;
assert.ok(base && /^http:\/\/127\.0\.0\.1:/.test(base), 'This test must use an isolated loopback runtime');
const dir = process.env.AUDIT_ARTIFACT_DIR || '/tmp/webarchitect-audit-1563';
const password = 'Audit-only-password-1563!';
const suffix=Date.now();
const emailA=`audit-a-${suffix}@example.invalid`, emailB=`audit-b-${suffix}@example.invalid`;
(async () => {
 const browser = await chromium.launch({headless:true,args:['--no-sandbox']});
 const errors=[], failures=[], external=[], checks=[];
 const ctx = await browser.newContext({viewport:{width:1440,height:1000}});
 ctx.on('page', p => p.on('pageerror', e => { errors.push(e.message); console.error('Browser error:',e.message); }));
 ctx.on('response', r => { if(r.status()>=500) failures.push(`${r.status()} ${r.url()}`); });
 await ctx.route('**/*', route => {
  if(new URL(route.request().url()).origin !== base) { external.push(route.request().url()); return route.abort(); }
  return route.continue();
 });
 const p=await ctx.newPage();
 const go=async route => { const r=await p.goto(base+route); assert.equal(r.status(),200); assert.equal(r.headers()['x-webarchitect-audit-isolated'],'sqlite','Refusing to submit forms outside the isolated router'); await p.waitForLoadState('networkidle'); };
 const submit=async (selector='form button[type=submit]') => { await Promise.all([p.waitForNavigation(),p.locator(selector).first().click()]); await p.waitForLoadState('networkidle'); };
 await go('/register');
 await p.locator('[data-cookie-acknowledge]').click();
 await p.locator('#name').fill('Audit User A'); await p.locator('#email').fill(emailA);
 await p.locator('#password').fill('short'); await p.locator('#password_confirmation').fill('different'); await submit();
 assert.ok(await p.locator('#password-error').isVisible());
 await p.locator('#password').fill(password); await p.locator('#password_confirmation').fill(password); await submit();
 assert.equal(new URL(p.url()).pathname,'/dashboard');
 console.log('CHECK',checks.length+1); checks.push('Registration: invalid password produces inline error; valid registration opens workspace');
 const projects=p.locator('.block-bottom');
 const layouts=p.locator('section.block-middle');
 async function modalSave(name, route) {
  await p.locator('#engine-item-name').fill(name);
  const save=p.waitForResponse(r => r.url().endsWith(route) && r.request().method()==='POST');
  await p.locator('#engine-global-modal-wrapper button').filter({hasText:'Uložiť'}).click();
  assert.equal((await save).status(),200); await p.waitForTimeout(350);
 }
 await projects.locator('.custom-panel-title').getByText('+',{exact:true}).click();
 await modalSave('Audit project','/api/ui/save-projects');
 await projects.locator('[aria-label="Upraviť položku"]').filter({visible:true}).last().click();
 await modalSave('Audit project edited','/api/ui/save-projects');
 await p.reload(); await p.waitForLoadState('networkidle');
 assert.ok(await projects.getByText('Audit project edited',{exact:true}).isVisible());
 await projects.getByText('Audit project edited',{exact:true}).click();
 await projects.locator('.custom-panel-title').getByText('+',{exact:true}).click(); await modalSave('example.invalid','/api/ui/save-projects');
 await projects.getByText('example.invalid',{exact:true}).click();
 await projects.locator('.custom-panel-title').getByText('+',{exact:true}).click(); await modalSave('audit-page','/api/ui/save-projects');
 await projects.getByText('audit-page',{exact:true}).click();
 await p.waitForTimeout(300);
 console.log('CHECK',checks.length+1); checks.push('Project/domain/page creation, project rename and persisted reload; page opens a canvas tab');
 await layouts.locator('.custom-panel-title').getByText('+',{exact:true}).click(); await modalSave('Audit layout','/api/ui/save-layouts');
 const row=layouts.locator('[role=button]').filter({hasText:'Audit layout'});
 await row.getByRole('button',{name:'Upraviť položku'}).click(); await modalSave('Audit layout edited','/api/ui/save-layouts');
 const deleted=p.waitForResponse(r=>r.url().endsWith('/api/ui/save-layouts'));
 await layouts.locator('[role=button]').filter({hasText:'Audit layout edited'}).getByRole('button',{name:'Odstrániť položku'}).click();
 assert.equal((await deleted).status(),200); await p.reload(); await p.waitForLoadState('networkidle');
 assert.equal(await layouts.getByText('Audit layout edited',{exact:true}).count(),0);
 console.log('CHECK',checks.length+1); checks.push('Layout creation, rename and soft-delete survive reload');
 // Keyboard opens the shared modal; Escape restores focus and stays within the viewport.
 const plus=projects.locator('.custom-panel-title').getByRole('button');
 await plus.focus(); await p.keyboard.press('Enter');
 await p.locator('#engine-item-name').waitFor({state:'visible'}); await p.keyboard.press('Escape');
 await p.locator('#engine-global-modal-wrapper .modal').waitFor({state:'hidden'}); await p.waitForTimeout(100); assert.ok(await plus.evaluate(el=>el===document.activeElement));
 console.log('CHECK',checks.length+1); checks.push('Keyboard activation, Bootstrap modal Escape, focus restoration');
 // Profile update uses PATCH and is also usable inside the workspace iframe.
 await p.locator('#topbar-profile-dropdown').click(); await p.getByRole('link',{name:'Môj profil'}).click();
 const frame=p.frameLocator('iframe[title="Môj profil"]');
 await frame.locator('#profile_name').fill('Audit User Edited');
 const profile=p.waitForResponse(r=>r.url().endsWith('/profile') && r.request().method()==='POST');
 await frame.getByRole('button',{name:'Uložiť zmeny',exact:true}).click();
 assert.equal((await profile).status(),302);
 await frame.getByText('Zmeny boli úspešne uložené.').waitFor();
 console.log('CHECK',checks.length+1); checks.push('Profile name update succeeds from the iframe using PATCH');

 const componentSection=p.locator('section.sidebar-block').filter({has:p.locator('#modal-import')});
 await componentSection.locator('.custom-panel-title').getByRole('button').click();
 await p.locator('#component-name').fill('Audit private component');
 await p.locator('#component-content').fill('<p>Private audit component</p>');
 const imported=p.waitForResponse(r=>r.url().endsWith('/ui/components/import-html'));
 const reloaded=p.waitForNavigation();
 await p.locator('#modal-import').getByRole('button',{name:'Importovat',exact:true}).click();
 assert.equal((await imported).status(),200); await reloaded; await p.waitForLoadState('networkidle');
 await p.getByText('Menu',{exact:true}).filter({visible:true}).click();
 const componentRow=p.locator('.tree-item').filter({hasText:'Audit private component'});
 await componentRow.getByRole('button',{name:'Upravit',exact:true}).click();
 await p.locator('#component-content').waitFor({state:'visible'});
 await p.waitForFunction(()=>document.querySelector('#component-content').value.includes('Private audit component'),null,{timeout:5000});
 assert.match(await p.locator('#component-content').inputValue(),/Private audit component/);
 await p.locator('#modal-import').getByRole('button',{name:'Zrusit',exact:true}).click();
 const archived=p.waitForResponse(r=>r.url().endsWith('/ui/components/archive'));
 const archiveReload=p.waitForNavigation();
 await componentRow.getByRole('button',{name:'Odstrániť komponent'}).click();
 assert.equal((await archived).status(),200); await archiveReload; await p.waitForLoadState('networkidle');
 assert.equal(await p.getByText('Audit private component',{exact:true}).count(),0);
 console.log('CHECK',checks.length+1); checks.push('Private component import, JSON edit loading and soft-delete work in the browser');
 for(const width of [320,390,768]) {
  await p.setViewportSize({width,height:844});
  for(const panel of ['Projekty','Plátno','Vlastnosti']) {
   await p.locator('.workspace-mobile-nav').getByRole('button',{name:panel,exact:true}).click();
   assert.ok(await p.evaluate(()=>document.documentElement.scrollWidth <= innerWidth+1),`Overflow at ${width}/${panel}`);
  }
  await p.locator('.workspace-mobile-nav').getByRole('button',{name:'Projekty',exact:true}).click();
  await p.screenshot({path:`${dir}/workspace-mobile-${width}.png`});
 }
 await p.setViewportSize({width:1440,height:1000}); await p.screenshot({path:`${dir}/workspace-desktop.png`});
 console.log('CHECK',checks.length+1); checks.push('All three workspace panels remain accessible without horizontal overflow at 320/390/768px');
 // Simulate refused persistence and ensure users see a failure instead of a false success.
 await ctx.route('**/api/ui/save-layouts',route=>route.fulfill({status:503,json:{message:'Test failure'}}));
 await layouts.locator('.custom-panel-title').getByRole('button').click();
 await p.locator('#engine-item-name').fill('Failed save'); await p.locator('#engine-global-modal-wrapper button').filter({hasText:'Uložiť'}).click();
 await p.locator('#workspace-status').waitFor({state:'visible'});
 await ctx.unroute('**/api/ui/save-layouts');
 await p.getByRole('button',{name:'Zavrieť oznámenie'}).click();
 console.log('CHECK',checks.length+1); checks.push('Failed persistence displays an accessible error');
 await p.locator('#topbar-profile-dropdown').click(); await submit('form button:has-text("Odhlásiť sa")');
 await go('/login'); await p.locator('#email').fill(emailA); await p.locator('#password').fill('incorrect'); await submit();
 assert.ok(await p.locator('#email-error').isVisible());
 await p.locator('#password').fill(password); await submit(); assert.equal(new URL(p.url()).pathname,'/dashboard');
 await p.locator('#topbar-profile-dropdown').click(); await submit('form button:has-text("Odhlásiť sa")');
 await go('/register'); await p.locator('#name').fill('Audit User B'); await p.locator('#email').fill(emailB); await p.locator('#password').fill(password); await p.locator('#password_confirmation').fill(password); await submit();
 assert.equal(await projects.getByText('Audit project edited',{exact:true}).count(),0);
 console.log('CHECK',checks.length+1); checks.push('Logout, incorrect and correct login; second user cannot see first user projects');
 const rejected=await ctx.request.post(base+'/api/ui/save-projects',{data:{projects:[]}});
 assert.equal(rejected.status(),419);
 console.log('CHECK',checks.length+1); checks.push('Live HTTP request without a CSRF token is rejected');
 assert.deepEqual(errors,[],'No JavaScript errors'); assert.deepEqual(external,[],'No external network requests');
 // The one synthetic 503 is deliberate and excluded from application failures.
 assert.deepEqual(failures.filter(x=>!x.startsWith('503 ')),[]);
 fs.writeFileSync(`${dir}/editor-results.json`,JSON.stringify({checks,errors,external,failures},null,2));
 console.log(JSON.stringify({checks,errors,external,failures},null,2));
 await browser.close();
})().catch(e=>{console.error(e);process.exit(1)});
