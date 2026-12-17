jQuery(function($){let button=$('#fb-install'),status=$('#fb-status'),log=$('#fb-log');button.on('click',function(){if(!$('#fb-confirm').is(':checked')){status.text('Potvrďte prosím testovací web.');return}$('#fb-p0').prop('disabled',true);button.prop('disabled',true);let phase='dependencies',offset=0;function step(){status.text('Probíhá: '+phase+'…');$.post(freshBuilder.url,{action:'fb_install_site',nonce:freshBuilder.nonce,phase:phase,offset:offset}).done(function(r){if(!r.success){status.text((r.data&&r.data.message)||'Instalace se nezdařila.');button.prop('disabled',false);$('#fb-p0').prop('disabled',false);return}(r.data.warnings||[]).forEach(function(w){log.append($('<p>').text(w))});if(r.data.done){status.text(r.data.message);button.prop('disabled',false);$('#fb-p0').prop('disabled',false);return}phase=r.data.phase;offset=r.data.offset;step()}).fail(function(){status.text('Spojení se přerušilo. Instalaci můžete bezpečně spustit znovu.');button.prop('disabled',false)})}step()})});

jQuery(function($){
    const button=$('#fb-p0'), install=$('#fb-install'), status=$('#fb-status'), log=$('#fb-log');
    button.on('click',function(){
        if(!$('#fb-confirm').is(':checked')){status.text('Potvrďte prosím testovací web a zálohu.');return;}
        const selection=$('.fb-target:checked:not(:disabled)').map(function(){return this.value}).get();
        if(!selection.length){status.text('Vyberte alespoň jednu stránku.');return;}
        button.prop('disabled',true);install.prop('disabled',true);log.empty();status.text('Sestavuji obchodní stránky…');
        $.post(freshBuilder.url,{action:'fb_apply_p0',nonce:freshBuilder.nonce,selection:selection,confirmed:1})
            .done(function(r){
                if(!r.success){status.text((r.data&&r.data.message)||'Aktualizace se nezdařila.');return;}
                const messages=r.data.messages||[];
                messages.forEach(m=>log.append($('<p>').text(m)));
                status.text(messages.some(m=>m.startsWith('CHYBA'))?'Aktualizace dokončena s chybami – viz výpis.':'Aktualizace dokončena – otevřete web a obnovte tuto stránku pro nový přehled.');
            }).fail(()=>status.text('Spojení se přerušilo. Zkontrolujte web a akci případně zopakujte.'))
            .always(()=>{button.prop('disabled',false);install.prop('disabled',false);});
    });
});
