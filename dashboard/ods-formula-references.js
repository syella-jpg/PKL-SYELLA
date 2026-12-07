/* Serialize report formulas as OpenFormula references; never change source cells or calculations. */
(function(root){
 const xml=value=>String(value).replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
 function toOpenFormula(input){
  const formula=String(input).replace(/^=/,'');if(/^of:=/.test(formula))return formula;
  let result='',i=0;
  const reference=/^(?:(?:'((?:[^']|'')+)'|([A-Za-z_][A-Za-z0-9_ .]*))!)?(\$?[A-Z]{1,3}\$?[1-9][0-9]*)(?::(?:(?:'((?:[^']|'')+)'|([A-Za-z_][A-Za-z0-9_ .]*))!)?(\$?[A-Z]{1,3}\$?[1-9][0-9]*))?/;
  while(i<formula.length){
   if(formula[i]==='"'){
    const start=i++;while(i<formula.length){if(formula[i++]==='"'){if(formula[i]==='"'){i++;continue;}break;}}
    result+=formula.slice(start,i);continue;
   }
   const match=(i===0||!/[A-Za-z0-9_.$]/.test(formula[i-1]))?formula.slice(i).match(reference):null;
   if(match&&!/[A-Za-z0-9_(]/.test(formula[i+match[0].length]||'')){
    const sheet=match[1]||match[2],endSheet=match[4]||match[5];
    const owner=name=>name?"$'"+name+"'.":'.';
    result+='['+owner(sheet)+match[3]+(match[6]?':'+owner(endSheet)+match[6]:'')+']';i+=match[0].length;continue;
   }
   result+=formula[i]===','?';':formula[i];i++;
  }
  return 'of:='+result;
 }
 function fixReportFormulaReferences(workbook,zip,X){
  const entry=X.CFB.find(zip,'content.xml');if(!entry)return;
  let content=new TextDecoder().decode(entry.content);
  content=content.replace(/<table:table\b[^>]*>[\s\S]*?<\/table:table>/g,table=>{
   const name=table.slice(0,table.indexOf('>')+1).match(/\btable:name="([^"]+)"/)?.[1];
   const sheet=Object.entries(workbook.Sheets).find(([key])=>xml(key)===name)?.[1];if(!sheet)return table;
   let r=0;
   return table.replace(/<table:table-row\b[^>]*?(?:\/>|>[\s\S]*?<\/table:table-row>)/g,row=>{
    const current=r;r+=Number(row.match(/table:number-rows-repeated="(\d+)"/)?.[1]||1);let c=0;
    return row.replace(/<table:(table-cell|covered-table-cell)\b[^>]*?(?:\/>|>[\s\S]*?<\/table:\1>)/g,cell=>{
     const tag=cell.match(/^<[^>]*>/)[0],col=c;c+=Number(tag.match(/table:number-columns-repeated="(\d+)"/)?.[1]||1);
     const formula=sheet[X.utils.encode_cell({r:current,c:col})]?.f;if(!formula)return cell;
     const attribute='table:formula="'+xml(toOpenFormula(formula))+'"';
     const opening=/\btable:formula=/.test(tag)?tag.replace(/table:formula="[^"]*"/,()=>attribute):tag.replace(/(\/?>)$/,ending=>' '+attribute+ending);
     return cell.replace(tag,()=>opening);
    });
   });
  });
  X.CFB.utils.cfb_add(zip,'content.xml',new TextEncoder().encode(content));
 }
 if(typeof module==='object'&&module.exports)module.exports={toOpenFormula,fixReportFormulaReferences};
 else {root.fixReportFormulaReferences=fixReportFormulaReferences;root.toReportOpenFormula=toOpenFormula;}
})(typeof window!=='undefined'?window:globalThis);
